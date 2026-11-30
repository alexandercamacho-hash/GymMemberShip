<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
header('Content-Type: application/json; charset=utf-8');

$username = strtolower(trim((string) ($_GET['u'] ?? '')));
$error = username_rules_error($username);

if ($error !== null) {
    json_response(['available' => false, 'message' => $error]);
}

$stmt = db()->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
$stmt->execute(['u' => $username]);
json_response($stmt->fetchColumn()
    ? ['available' => false, 'message' => 'This username is already taken.']
    : ['available' => true, 'message' => 'Username is available.']);
