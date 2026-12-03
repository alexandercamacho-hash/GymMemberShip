<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$reset = $_SESSION['reset'] ?? null;
$pending = pending_flow('reset');
if (!is_array($reset) || ($reset['stage'] ?? '') !== 'otp' || !$pending) {
    set_flash('warning', 'Complete the security question step first.');
    redirect('forgot.php');
}

$stmt = db()->prepare('SELECT email, username FROM users WHERE id_number = :id LIMIT 1');
$stmt->execute(['id' => $reset['id_number']]);
$user = $stmt->fetch();

if (!$user) {
    unset($_SESSION['reset']);
    set_flash('warning', 'That account could not be found. Please start Forgot Password again.');
    redirect('forgot.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }
    if (post('action') === 'resend') {
        $status = resend_status($reset['id_number'], 'reset');
        if ($status['wait'] > 0) {
            $error = 'Please wait ' . $status['wait'] . ' seconds before requesting another code.';
        } elseif ($status['remaining'] <= 0) {
            $error = 'Resend limit reached. Please request a new code later.';
        } else {
            issue_otp($reset['id_number'], 'reset', $user['email'], $user['username'], $reset['user_id']);
            record_resend($reset['id_number'], 'reset');
            set_flash('success', 'A new reset code has been sent to your email.');
            redirect('forgot_otp.php');
        }
    } else {
        $result = verify_otp($reset['id_number'], 'reset', post('otp'), $reset['username'], $reset['user_id']);
        if ($result === 'ok') {
            $_SESSION['reset']['stage'] = 'change';
            redirect('change_password.php');
        }
        $error = match ($result) {
            'wrong'     => 'Incorrect OTP. Please try again.',
            'expired'   => 'This OTP has expired. Request a new one.',
            'exhausted' => 'Too many wrong OTP entries. Request a new one.',
            default     => 'No active OTP. Request a new one.',
        };
    }
}

$seconds = otp_countdown($pending);
$resend = resend_status($reset['id_number'], 'reset');

$pageTitle = 'Reset Code';
$headerMode = 'login';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold">Password reset code</h1>
        <p class="text-secondary">Enter the 6-digit code sent to <strong><?= e(mail_recipient($user['email'])) ?></strong><?= mail_recipient($user['email']) !== $user['email'] ? ' <span class="small">(demo inbox)</span>' : '' ?>.</p>
        <?= demo_otp_alert('reset') ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="card"><div class="card-body">
            <form method="post" action="<?= e(url('forgot_otp.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="verify">
                <label class="form-label" for="otp">One-time password</label>
                <input class="form-control" id="otp" name="otp" inputmode="numeric" maxlength="6" pattern="\d{6}" required>
                <p class="mt-2">Time remaining: <span class="countdown" data-countdown="<?= e($seconds) ?>"><?= e($seconds) ?>s</span></p>
                <button class="btn btn-primary" type="submit">Continue</button>
            </form>
            <hr class="border-secondary my-4">
            <form method="post" action="<?= e(url('forgot_otp.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend">
                <button class="btn btn-outline-light" type="submit" <?= $resend['wait'] > 0 || $resend['remaining'] <= 0 ? 'disabled' : '' ?>>Resend OTP</button>
                <?php if (!empty($resend['unlimited'])): ?>
                    <span class="text-secondary small ms-2">Demo mode: unlimited resends.</span>
                <?php elseif ($resend['wait'] > 0): ?>
                    <span class="countdown ms-2" data-countdown="<?= e($resend['wait']) ?>"><?= e($resend['wait']) ?>s</span>
                <?php endif; ?>
            </form>
        </div></div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
