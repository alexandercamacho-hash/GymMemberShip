<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

if (is_logged_in() || current_user() !== null) {
    $user = current_user();
    log_event('LOGOUT', $user['username'] ?? null, $user['id'] ?? null, 'Session destroyed');
}
destroy_session();
redirect('login.php' . (isset($_GET['timeout']) ? '?timeout=1' : ''));
