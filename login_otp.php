<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$pending = pending_flow('login');
if (!$pending) {
    set_flash('warning', 'Log-in with your password first.');
    redirect('login.php');
}

$stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
$stmt->execute(['id' => $pending['id_number']]);
$user = $stmt->fetch();

if (!$user || lock_remaining($user) > 0 || $user['status'] !== 'active') {
    unset($_SESSION['pending']);
    set_flash('warning', 'Please sign in again.');
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }

    if (post('action') === 'resend') {
        $status = resend_status($pending['id_number'], 'login');
        if ($status['wait'] > 0) {
            $error = 'Please wait ' . $status['wait'] . ' seconds before requesting another code.';
        } elseif ($status['remaining'] <= 0) {
            $error = 'Resend limit reached. Please request a new code later.';
        } else {
            issue_otp($pending['id_number'], 'login', $user['email'], $user['username'], (int) $user['id']);
            record_resend($pending['id_number'], 'login');
            set_flash('success', 'A new log-in code has been sent to your email.');
            redirect('login_otp.php');
        }
    } else {
        $result = verify_otp($pending['id_number'], 'login', post('otp'), $user['username'], (int) $user['id']);
        if ($result === 'ok') {
            create_session($user);
            log_event('LOGIN_SUCCESS', $user['username'], (int) $user['id'], 'Password and OTP correct');
            unset($_SESSION['pending']);
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(dashboard_url());
        }
        record_failed_login($user['username'], $user);
        bump_session_failures();
        $error = match ($result) {
            'wrong'     => 'Incorrect OTP. Please try again.',
            'expired'   => 'This OTP has expired. Request a new one.',
            'exhausted' => 'Too many wrong OTP entries. Request a new one.',
            default     => 'No active OTP. Request a new one.',
        };
        if (lock_remaining($user) > 0) {
            unset($_SESSION['pending']);
            set_flash('danger', 'Too many failed attempts. Your account is temporarily locked.');
            redirect('login.php');
        }
    }
}

$seconds = otp_countdown($pending);
$resend = resend_status($pending['id_number'], 'login');

$pageTitle = 'Log-in Code';
$headerMode = 'login';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold">Enter your log-in code</h1>
        <p class="text-secondary">We emailed a 6-digit code to <strong><?= e(mail_recipient($user['email'])) ?></strong><?= mail_recipient($user['email']) !== $user['email'] ? ' <span class="small">(demo inbox)</span>' : '' ?>. No session is active until you enter it.</p>
        <?= demo_otp_alert('login') ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="card">
            <div class="card-body">
                <form method="post" action="<?= e(url('login_otp.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify">
                    <label class="form-label" for="otp">One-time password</label>
                    <input class="form-control" id="otp" name="otp" inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="one-time-code" required>
                    <p class="mt-2">Time remaining: <span class="countdown" data-countdown="<?= e($seconds) ?>"><?= e($seconds) ?>s</span></p>
                    <button class="btn btn-primary" type="submit">Continue</button>
                </form>
                <hr class="border-secondary my-4">
                <form method="post" action="<?= e(url('login_otp.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="resend">
                    <button class="btn btn-outline-light" type="submit" <?= $resend['wait'] > 0 || $resend['remaining'] <= 0 ? 'disabled' : '' ?>>Resend OTP</button>
                    <?php if (!empty($resend['unlimited'])): ?>
                        <span class="text-secondary small ms-2">Demo mode: unlimited resends.</span>
                    <?php else: ?>
                        <?php if ($resend['wait'] > 0): ?><span class="countdown ms-2" data-countdown="<?= e($resend['wait']) ?>"><?= e($resend['wait']) ?>s</span><?php endif; ?>
                        <span class="text-secondary small ms-2"><?= e($resend['remaining']) ?> of 3 resends left in 15 minutes.</span>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
