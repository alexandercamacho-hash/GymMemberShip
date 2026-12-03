<?php
declare(strict_types=1);

/** Keep the code in this session only when the email could not be sent. */
function remember_demo_otp(string $purpose, string $code): void
{
    if (!DEMO_OTP_ON_SCREEN) {
        return;
    }
    $_SESSION['demo_otp'][$purpose] = [
        'code'    => $code,
        'expires' => time() + OTP_EXPIRY_MIN * 60,
    ];
}

function demo_otp_code(string $purpose): ?string
{
    if (!DEMO_OTP_ON_SCREEN) {
        return null;
    }
    $row = $_SESSION['demo_otp'][$purpose] ?? null;
    if (!is_array($row) || (int) ($row['expires'] ?? 0) < time()) {
        unset($_SESSION['demo_otp'][$purpose]);
        return null;
    }
    return (string) ($row['code'] ?? '');
}

function clear_demo_otp(string $purpose): void
{
    unset($_SESSION['demo_otp'][$purpose]);
}

/** Warning box with the on-screen code, used by verify/login/reset OTP pages. */
function demo_otp_alert(string $purpose): string
{
    $code = demo_otp_code($purpose);
    if ($code === null || $code === '') {
        return '';
    }
    return '<div class="alert alert-warning" role="alert">'
        . '<strong>Demo mode:</strong> the email could not be sent, so your code is '
        . '<span class="fs-4 fw-bold font-monospace">' . e($code) . '</span>.'
        . '<span class="d-block small mt-1">Configure Gmail in <code>setup_mail.php</code>, then set '
        . '<code>DEMO_OTP_ON_SCREEN</code> to <code>false</code> to hide codes.</span>'
        . '</div>';
}

/** Invalidate any previous code, then issue a secure 6-digit OTP by email. */
function issue_otp(string $idNumber, string $purpose, string $email, string $username, ?int $userId = null): bool
{
    $pdo = db();

    $stmt = $pdo->prepare('UPDATE otps SET consumed = 1 WHERE id_number = :id AND purpose = :purpose AND consumed = 0');
    $stmt->execute(['id' => $idNumber, 'purpose' => $purpose]);

    $code = (string) random_int(100000, 999999);
    $hash = password_hash($code, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO otps (id_number, purpose, code_hash, expires_at) VALUES (:id, :purpose, :hash, DATE_ADD(NOW(), INTERVAL :mins MINUTE))'
    );
    $stmt->bindValue(':id', $idNumber);
    $stmt->bindValue(':purpose', $purpose);
    $stmt->bindValue(':hash', $hash);
    $stmt->bindValue(':mins', OTP_EXPIRY_MIN, PDO::PARAM_INT);
    $stmt->execute();

    $sent = send_otp_email($email, $code, OTP_EXPIRY_MIN, $purpose, $username, $userId);
    if ($sent) {
        clear_demo_otp($purpose);
        log_event('OTP_SENT', $username, $userId, ucfirst($purpose) . ' OTP emailed');
    } else {
        remember_demo_otp($purpose, $code);
        log_event('OTP_EMAIL_FAILED', $username, $userId, ucfirst($purpose) . ' OTP shown on screen (demo fallback)');
    }
    return $sent;
}

/** 60-second cooldown, at most 3 resends per 15 minutes. */
function resend_status(string $idNumber, string $purpose): array
{
    if (DEMO_UNLIMITED_OTP_RESEND) {
        return ['wait' => 0, 'remaining' => 3, 'unlimited' => true];
    }

    $stmt = db()->prepare(
        'SELECT MAX(created_at) AS last_at, COUNT(*) AS recent FROM otp_resends
         WHERE id_number = :id AND purpose = :purpose AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
    );
    $stmt->execute(['id' => $idNumber, 'purpose' => $purpose]);
    $row = $stmt->fetch();

    $wait = 0;
    if (!empty($row['last_at'])) {
        $wait = max(0, 60 - (time() - strtotime($row['last_at'])));
    }
    return ['wait' => $wait, 'remaining' => max(0, 3 - (int) $row['recent']), 'unlimited' => false];
}

function record_resend(string $idNumber, string $purpose): void
{
    $stmt = db()->prepare('INSERT INTO otp_resends (id_number, purpose) VALUES (:id, :purpose)');
    $stmt->execute(['id' => $idNumber, 'purpose' => $purpose]);
}

/** Returns: 'ok', 'expired', 'used', 'wrong', 'exhausted'. */
function verify_otp(string $idNumber, string $purpose, string $code, string $username, ?int $userId = null): string
{
    $stmt = db()->prepare(
        'SELECT * FROM otps WHERE id_number = :id AND purpose = :purpose AND consumed = 0 ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['id' => $idNumber, 'purpose' => $purpose]);
    $otp = $stmt->fetch();

    if (!$otp) {
        log_event('OTP_FAILED', $username, $userId, 'No active OTP');
        return 'used';
    }
    if (strtotime($otp['expires_at']) < time()) {
        log_event('OTP_FAILED', $username, $userId, 'Expired OTP');
        return 'expired';
    }
    if ((int) $otp['attempts'] >= 3) {
        log_event('OTP_FAILED', $username, $userId, 'OTP attempt limit reached');
        return 'exhausted';
    }

    if (!preg_match('/^\d{6}$/', $code) || !password_verify($code, $otp['code_hash'])) {
        $stmt = db()->prepare('UPDATE otps SET attempts = attempts + 1 WHERE id = :id');
        $stmt->execute(['id' => $otp['id']]);
        log_event('OTP_FAILED', $username, $userId, 'Wrong OTP');
        return 'wrong';
    }

    $stmt = db()->prepare('UPDATE otps SET consumed = 1 WHERE id = :id');
    $stmt->execute(['id' => $otp['id']]);
    clear_demo_otp($purpose);
    return 'ok';
}

/** Guard for OTP / reset pages: no direct URL access without the prior step. */
function pending_flow(?string $purpose = null): ?array
{
    $pending = $_SESSION['pending'] ?? null;
    if (!is_array($pending) || empty($pending['id_number'])) {
        return null;
    }
    if ($purpose !== null && ($pending['purpose'] ?? '') !== $purpose) {
        return null;
    }
    return $pending;
}

function start_pending_flow(string $idNumber, string $purpose, string $username, ?int $userId = null): void
{
    $_SESSION['pending'] = [
        'id_number' => $idNumber,
        'purpose'   => $purpose,
        'username'  => $username,
        'user_id'   => $userId,
    ];
    session_regenerate_id(true);
}

function otp_countdown(array $pending): int
{
    $stmt = db()->prepare('SELECT expires_at FROM otps WHERE id_number = :id AND purpose = :purpose AND consumed = 0 ORDER BY id DESC LIMIT 1');
    $stmt->execute(['id' => $pending['id_number'], 'purpose' => $pending['purpose']]);
    $expires = $stmt->fetchColumn();
    return $expires ? max(0, strtotime($expires) - time()) : 0;
}
