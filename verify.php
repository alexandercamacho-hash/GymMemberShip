<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$pending = pending_flow('register');
if (!$pending) {
    set_flash('warning', 'Verify your account from the registration page first.');
    redirect('register.php');
}

$stmt = db()->prepare('SELECT id_number, email, username, status FROM users WHERE id_number = :id LIMIT 1');
$stmt->execute(['id' => $pending['id_number']]);
$account = $stmt->fetch();

if (!$account || $account['status'] === 'active') {
    unset($_SESSION['pending']);
    set_flash('info', 'This account is already verified. Please log-in.');
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }

    if (post('action') === 'resend') {
        $status = resend_status($pending['id_number'], 'register');
        if ($status['wait'] > 0) {
            $error = 'Please wait ' . $status['wait'] . ' seconds before requesting another code.';
        } elseif ($status['remaining'] <= 0) {
            $error = 'Resend limit reached. Please request a new code later.';
        } else {
            issue_otp($pending['id_number'], 'register', $account['email'], $account['username'], $pending['user_id']);
            record_resend($pending['id_number'], 'register');
            set_flash('success', 'A new OTP has been sent to your email.');
            redirect('verify.php');
        }
    } else {
        $result = verify_otp($pending['id_number'], 'register', post('otp'), $account['username'], $pending['user_id']);
        if ($result === 'ok') {
            $stmt = db()->prepare("UPDATE users SET status = 'active' WHERE id_number = :id");
            $stmt->execute(['id' => $pending['id_number']]);
            log_event('ACCOUNT_VERIFIED', $account['username'], $pending['user_id'], 'Registration OTP accepted');
            unset($_SESSION['pending']);
            set_flash('success', 'Account verified. You can now log-in.');
            redirect('login.php');
        }
        $error = match ($result) {
            'wrong'      => 'Incorrect OTP. Please try again.',
            'expired'    => 'This OTP has expired. Request a new one.',
            'exhausted'  => 'Too many wrong OTP entries. Request a new one.',
            default      => 'No active OTP. Request a new one.',
        };
    }
}

$seconds = otp_countdown($pending);
$resend = resend_status($pending['id_number'], 'register');

$pageTitle = 'Verify Account';
$headerMode = 'register';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold">Verify your account</h1>
        <p class="text-secondary">Enter the 6-digit code sent to <strong><?= e(mail_recipient($account['email'])) ?></strong><?= mail_recipient($account['email']) !== $account['email'] ? ' <span class="small">(demo inbox)</span>' : '' ?>. It expires in <?= e(OTP_EXPIRY_MIN) ?> minutes.</p>
        <?= demo_otp_alert('register') ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= e(url('verify.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify">
                    <label class="form-label" for="otp">Verification code</label>
                    <input class="form-control" id="otp" name="otp" inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="one-time-code" required>
                    <p class="mt-2">Time remaining: <span class="countdown" data-countdown="<?= e($seconds) ?>"><?= e($seconds) ?>s</span></p>
                    <button class="btn btn-primary" type="submit">Verify</button>
                </form>
                <hr class="border-secondary my-4">
                <form method="post" action="<?= e(url('verify.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="resend">
                    <button class="btn btn-outline-light" type="submit" <?= $resend['wait'] > 0 || $resend['remaining'] <= 0 ? 'disabled' : '' ?>>Resend OTP</button>
                    <?php if (!empty($resend['unlimited'])): ?>
                        <span class="text-secondary small ms-2">Demo mode: unlimited resends.</span>
                    <?php else: ?>
                        <?php if ($resend['wait'] > 0): ?>
                            <span class="countdown ms-2" data-countdown="<?= e($resend['wait']) ?>"><?= e($resend['wait']) ?>s</span>
                        <?php endif; ?>
                        <span class="text-secondary small ms-2"><?= e($resend['remaining']) ?> of 3 resends left in 15 minutes.</span>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
