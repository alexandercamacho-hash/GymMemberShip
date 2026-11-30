<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    echo 'Page Not Found.';
    exit;
}

require_once dirname(__DIR__) . '/config/app.php';

date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');
$pdo = db();

$stmt = $pdo->prepare("SELECT * FROM activity_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$stmt->execute();
$events = $stmt->fetchAll();

/* Pattern 1: one IP with at least the IP block threshold, any account. */
$stmt = $pdo->prepare(
    "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND ip_address IS NOT NULL
       AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
     GROUP BY ip_address HAVING failures >= :threshold"
);
$stmt->bindValue(':threshold', IP_BLOCK_THRESHOLD, PDO::PARAM_INT);
$stmt->execute();
$ipFindings = $stmt->fetchAll();

/* Pattern 2: one username with failures from 3 or more different IPs. */
$stmt = $pdo->prepare(
    "SELECT username_typed, COUNT(DISTINCT ip_address) AS ip_count
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND username_typed IS NOT NULL
       AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
     GROUP BY username_typed HAVING ip_count >= 3"
);
$stmt->execute();
$targeted = $stmt->fetchAll();

/* Pattern 3: 5 or more OTP failures for one account in any 10-minute window. */
$stmt = $pdo->prepare(
    "SELECT a.username_typed, COUNT(*) AS failures
     FROM activity_log a
     WHERE a.event_type = 'OTP_FAILED' AND a.username_typed IS NOT NULL
       AND a.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
       AND (
           SELECT COUNT(*) FROM activity_log b
           WHERE b.event_type = 'OTP_FAILED' AND b.username_typed = a.username_typed
             AND b.created_at BETWEEN a.created_at AND DATE_ADD(a.created_at, INTERVAL 10 MINUTE)
       ) >= 5
     GROUP BY a.username_typed"
);
$stmt->execute();
$otpFindings = $stmt->fetchAll();

/* Pattern 4: successful log-in between midnight and 5 AM, Philippine time. */
$stmt = $pdo->prepare(
    "SELECT username_typed, created_at FROM activity_log
     WHERE event_type = 'LOGIN_SUCCESS' AND HOUR(created_at) < 5
       AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
);
$stmt->execute();
$offHours = $stmt->fetchAll();

$findings = [];
foreach ($ipFindings as $row) {
    $findings[] = ['IP over threshold', $row['ip_address'], 'HIGH', $row['failures'] . ' failures, ' . $row['usernames'] . ' usernames'];
}
foreach ($targeted as $row) {
    $findings[] = ['Account targeted', $row['username_typed'], 'MED', 'failures from ' . $row['ip_count'] . ' IPs'];
}
foreach ($otpFindings as $row) {
    $findings[] = ['OTP guessing', $row['username_typed'], 'MED', $row['failures'] . ' wrong OTPs in 10 min'];
}
foreach ($offHours as $row) {
    $findings[] = ['Off-hours log-in', $row['username_typed'], 'LOW', date('M d, Y h:i A', strtotime($row['created_at'])) . ' PHT'];
}

$insert = $pdo->prepare(
    'INSERT IGNORE INTO security_flags (pattern, target, severity, details, flag_date) VALUES (:pattern, :target, :severity, :details, :today)'
);
$new = 0;
foreach ($findings as $finding) {
    $insert->execute([
        'pattern'  => $finding[0],
        'target'   => $finding[1],
        'severity' => $finding[2],
        'details'  => $finding[3],
        'today'    => $today,
    ]);
    $new += $insert->rowCount();
}

$already = count($findings) - $new;

echo "IT 107 Monitoring Report  -  " . date('Y-m-d H:i') . " PHT" . PHP_EOL;
echo "Scanned: " . number_format(count($events)) . " events (last 24 hours)" . PHP_EOL;
if (!$findings) {
    echo "No attack patterns detected." . PHP_EOL;
} else {
    foreach ($findings as $f) {
        printf("[%-4s] %-20s %-25s %s" . PHP_EOL, $f[2], $f[0], $f[1], $f[3]);
    }
}
echo "New flags written: $new      Already flagged today: $already" . PHP_EOL;
