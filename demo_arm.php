<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

require_login();

if (DEMO_SESSION_SECONDS > 0 && empty($_SESSION['demo_start'])) {
    $_SESSION['demo_start'] = time();
}

echo json_encode([
    'grace' => demo_grace_left(),
    'remaining' => session_seconds_left(),
]);
