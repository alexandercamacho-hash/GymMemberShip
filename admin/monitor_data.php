<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
no_store();

if (session_expiry_reason() !== null) {
    json_response(['error' => 'Session expired'], 401);
}

$user = current_user();
if ($user === null || $user['role'] !== 'admin') {
    log_event('ADMIN_ACCESS_DENIED', $user['username'] ?? null, $user['id'] ?? null, 'Monitor JSON endpoint');
    json_response(['error' => 'Access denied'], 403);
}

$filters = [
    'from'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? (string) $_GET['from'] : '',
    'to'       => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? (string) $_GET['to'] : '',
    'event'    => substr((string) ($_GET['event'] ?? ''), 0, 40),
    'username' => substr((string) ($_GET['username'] ?? ''), 0, 100),
    'ip'       => substr((string) ($_GET['ip'] ?? ''), 0, 45),
];

json_response([
    'summary' => today_summary(),
    'chart'   => failed_per_hour(),
    'ips'     => top_ips(),
    'flags'   => latest_flags(),
    'events'  => recent_events($filters),
]);
