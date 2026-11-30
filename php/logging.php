<?php
declare(strict_types=1);

/** Append-only event log. Nothing in the application updates or deletes a row. */
function log_event(string $eventType, ?string $usernameTyped = null, ?int $userId = null, ?string $details = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_log (event_type, username_typed, user_id, ip_address, user_agent, details)
         VALUES (:event, :username, :user_id, :ip, :agent, :details)'
    );
    $stmt->execute([
        'event'    => $eventType,
        'username' => $usernameTyped === null ? null : mb_substr($usernameTyped, 0, 255),
        'user_id'  => $userId,
        'ip'       => client_ip(),
        'agent'    => user_agent(),
        'details'  => $details === null ? null : mb_substr($details, 0, 500),
    ]);
}

function ip_failure_count(string $ip, int $minutes = 10): int
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND ip_address = :ip
           AND created_at >= DATE_SUB(NOW(), INTERVAL :mins MINUTE)"
    );
    $stmt->bindValue(':ip', $ip);
    $stmt->bindValue(':mins', $minutes, PDO::PARAM_INT);
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function is_ip_blocked(string $ip): bool
{
    $stmt = db()->prepare('SELECT 1 FROM ip_blocks WHERE ip_address = :ip AND blocked_until > NOW() LIMIT 1');
    $stmt->execute(['ip' => $ip]);
    return (bool) $stmt->fetchColumn();
}

function block_ip(string $ip, int $failures): void
{
    $stmt = db()->prepare(
        'INSERT INTO ip_blocks (ip_address, failures, window_start, blocked_until)
         VALUES (:ip, :failures, NOW(), DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
    );
    $stmt->execute(['ip' => $ip, 'failures' => $failures]);
    log_event('IP_BLOCKED', null, null, $ip . ' — ' . $failures . ' failures in 10 minutes');
}

function today_summary(): array
{
    $pdo = db();
    $count = fn(string $sql): int => (int) $pdo->query($sql)->fetchColumn();

    return [
        'login_success' => $count("SELECT COUNT(*) FROM activity_log WHERE event_type='LOGIN_SUCCESS' AND DATE(created_at)=CURDATE()"),
        'login_failed'  => $count("SELECT COUNT(*) FROM activity_log WHERE event_type='LOGIN_FAILED' AND DATE(created_at)=CURDATE()"),
        'locked'        => $count('SELECT COUNT(*) FROM users WHERE locked_until > NOW()'),
        'ips_blocked'   => $count('SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()'),
        'otp_sent'      => $count("SELECT COUNT(*) FROM activity_log WHERE event_type='OTP_SENT' AND DATE(created_at)=CURDATE()"),
        'otp_failed'    => $count("SELECT COUNT(*) FROM activity_log WHERE event_type='OTP_FAILED' AND DATE(created_at)=CURDATE()"),
        'alerts'        => $count("SELECT COUNT(*) FROM activity_log WHERE event_type='ALERT_EMAIL_SENT' AND DATE(created_at)=CURDATE()"),
    ];
}

/** Failed log-ins per hour for the last 24 hours, oldest first. */
function failed_per_hour(): array
{
    $rows = db()->query(
        "SELECT DATE_FORMAT(created_at, '%H:00') AS hour_label, COUNT(*) AS total
         FROM activity_log
         WHERE event_type='LOGIN_FAILED' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
         GROUP BY HOUR(created_at), hour_label
         ORDER BY HOUR(created_at)"
    )->fetchAll();

    $map = [];
    foreach ($rows as $row) {
        $map[$row['hour_label']] = (int) $row['total'];
    }
    return $map;
}

/** Five IPs with the most failures in the last 24 hours. */
function top_ips(): array
{
    $rows = db()->query(
        "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
         FROM activity_log
         WHERE event_type='LOGIN_FAILED' AND ip_address IS NOT NULL
           AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
         GROUP BY ip_address
         ORDER BY failures DESC
         LIMIT 5"
    )->fetchAll();

    foreach ($rows as &$row) {
        $stmt = db()->prepare('SELECT 1 FROM ip_blocks WHERE ip_address = :ip AND blocked_until > NOW() LIMIT 1');
        $stmt->execute(['ip' => $row['ip_address']]);
        $row['blocked'] = (bool) $stmt->fetchColumn();
    }
    return $rows;
}

function latest_flags(): array
{
    return db()->query('SELECT * FROM security_flags WHERE flag_date = CURDATE() ORDER BY id DESC LIMIT 10')->fetchAll();
}

/** Recent events with optional filters. Values are escaped by the caller with e(). */
function recent_events(array $filters = []): array
{
    $where = [];
    $params = [];

    if (!empty($filters['from'])) {
        $where[] = 'created_at >= :from';
        $params['from'] = $filters['from'] . ' 00:00:00';
    }
    if (!empty($filters['to'])) {
        $where[] = 'created_at <= :to';
        $params['to'] = $filters['to'] . ' 23:59:59';
    }
    if (!empty($filters['event'])) {
        $where[] = 'event_type = :event';
        $params['event'] = $filters['event'];
    }
    if (!empty($filters['username'])) {
        $where[] = 'username_typed LIKE :username';
        $params['username'] = '%' . $filters['username'] . '%';
    }
    if (!empty($filters['ip'])) {
        $where[] = 'ip_address LIKE :ip';
        $params['ip'] = '%' . $filters['ip'] . '%';
    }

    $sql = 'SELECT * FROM activity_log';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC LIMIT 50';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function event_types(): array
{
    return db()->query('SELECT DISTINCT event_type FROM activity_log ORDER BY event_type')->fetchAll(PDO::FETCH_COLUMN);
}
