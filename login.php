<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/php/captcha.php';

no_store();

if (is_logged_in()) {
    redirect(dashboard_url());
}

$error = '';
$username = '';
$attemptsLeft = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }

    $blocked = is_ip_blocked(client_ip());
    $captchaOk = captcha_verify(post('captcha'));
    if (!$captchaOk) {
        log_event('CAPTCHA_FAILED', $username, null, 'Login CAPTCHA');
    }

    if ($blocked) {
        $error = 'Too many failed attempts from this network. Please try again later.';
    } elseif (!$captchaOk) {
        $error = 'Invalid username or password.';
    } elseif ($username === '' || $password === '') {
        $error = 'Invalid username or password.';
    } else {
        $user = find_user($username);

        if (!$user || !password_verify($password, $user['password']) || $user['status'] !== 'active') {
            $attemptsLeft = record_failed_login($username, $user ?: null);
            bump_session_failures();
            $error = 'Invalid username or password.';
        } elseif (lock_remaining($user) > 0) {
            $error = 'Invalid username or password.';
        } else {
            $otpSent = issue_otp($user['id_number'], 'login', $user['email'], $user['username'], (int) $user['id']);
            start_pending_flow($user['id_number'], 'login', $user['username'], (int) $user['id']);
            $_SESSION['login_otp_sent'] = $otpSent;
            redirect('login_otp.php');
        }
    }
    captcha_refresh(); // new image after every attempt
} else {
    captcha_refresh();
}

$attemptUser = find_user($username);
$lockedFor = lock_remaining($attemptUser ?: null);
if ($lockedFor > 0) {
    $error = 'Too many failed attempts.';
    $attemptsLeft = 0;
}
$forgotVisible = session_failure_count() >= FORGOT_LINK_FAILURES;

$attemptNo = $lockedFor > 0 ? 3 : max(0, min(3, 3 - (int) ($attemptsLeft ?? 3)));

$pageTitle = 'Log-in';
$headerMode = 'login';
$loginLayout = true;
include __DIR__ . '/php/layout_head.php';
?>
<main class="login-page">
    <div class="login-shell">
        <section class="login-hero">
            <span class="login-eyebrow"><i class="bi bi-activity"></i> Train · Track · Achieve</span>
            <h1>Welcome<span>!</span></h1>
            <p class="login-lead">Sign in to your account and continue your fitness journey with <strong>FltTrack</strong>.</p>
            <ul class="login-features">
                <li><span class="login-feature-icon"><i class="bi bi-graph-up-arrow"></i></span><span>Track<br>Progress</span></li>
                <li><span class="login-feature-icon"><i class="bi bi-trophy"></i></span><span>Achieve<br>Goals</span></li>
                <li><span class="login-feature-icon"><i class="bi bi-heart-pulse"></i></span><span>Live<br>Healthier</span></li>
            </ul>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <div class="login-logo"><i class="bi bi-lightning-charge-fill"></i></div>
                <h2>Sign In</h2>
                <p class="login-sub">Two-step log-in: password, then a one-time code emailed to you.</p>

                <?php if (isset($_GET['timeout']) && DEMO_SESSION_SECONDS <= 0): ?>
                    <div class="alert alert-warning">Your session expired after <?= (int) IDLE_TIMEOUT_MIN ?> minutes of inactivity.</div>
                <?php endif; ?>
                <?php if (isset($_GET['inactive'])): ?><div class="alert alert-warning">This account is not active yet.</div><?php endif; ?>
                <?php if (isset($_SESSION['login_otp_sent']) && $_SESSION['login_otp_sent'] === false): ?>
                    <div class="alert alert-warning">The OTP email could not be sent. Check your mail configuration or ask the owner to resend.</div>
                    <?php unset($_SESSION['login_otp_sent']); ?>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                        <i class="bi bi-shield-exclamation fs-5 lh-1"></i>
                        <div class="flex-grow-1">
                            <strong><?= e($error) ?></strong>
                            <?php if ($lockedFor > 0 || $attemptsLeft !== null): ?>
                                <div class="login-attempt-status">
                                    <div class="login-attempt-message">
                                        <i class="bi <?= $lockedFor > 0 ? 'bi-lock-fill' : 'bi-exclamation-triangle-fill' ?>" aria-hidden="true"></i>
                                        <span>
                                            <strong>Attempt <?= (int) $attemptNo ?> of 3</strong>
                                            <?php if ($lockedFor > 0): ?>
                                                <span class="login-attempt-sub">Account locked. Try again in
                                                    <strong><span class="countdown" data-lock-until="<?= e($lockedFor) ?>" aria-live="off"><?= e($lockedFor) ?>s</span></strong>.
                                                </span>
                                            <?php elseif ($attemptsLeft !== null && $attemptsLeft > 0): ?>
                                                <span class="login-attempt-sub"><?= (int) $attemptsLeft ?> attempt<?= $attemptsLeft === 1 ? '' : 's' ?> left before the account locks for <?= (int) LOCKOUT_T1 ?> seconds.</span>
                                            <?php else: ?>
                                                <span class="login-attempt-sub">No attempts left. The account is temporarily locked.</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="login-attempt-meter" role="img" aria-label="Attempt <?= (int) $attemptNo ?> of 3">
                                        <span class="login-attempt-dots" aria-hidden="true">
                                            <?php for ($i = 1; $i <= 3; $i++): ?>
                                                <span<?= $i <= $attemptNo ? ' class="is-on"' : '' ?>></span>
                                            <?php endfor; ?>
                                        </span>
                                        <span class="login-attempt-count" aria-hidden="true"><?= (int) $attemptNo ?>/3</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('login.php')) ?>" autocomplete="off" class="login-form">
                    <?= csrf_field() ?>
                    <div class="login-field">
                        <label class="login-label" for="username"><i class="bi bi-envelope"></i> Username or Email <span>*</span></label>
                        <input class="form-control login-input" id="username" name="username" value="<?= e($username) ?>" placeholder="Enter your email or username..." required>
                    </div>
                    <div class="login-field">
                        <label class="login-label" for="password"><i class="bi bi-lock"></i> Password <span>*</span></label>
                        <div class="login-pass">
                            <input class="form-control login-input" id="password" name="password" type="password" placeholder="Enter your password..." required>
                            <button class="login-eye" type="button" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye-slash"></i></button>
                        </div>
                    </div>
                    <div class="login-captcha">
                        <div class="login-captcha-visual">
                            <img data-captcha-image src="<?= e(url('captcha.php')) ?>" alt="CAPTCHA image">
                            <button class="login-newimage" type="button" data-captcha-refresh><i class="bi bi-arrow-clockwise"></i> New image</button>
                        </div>
                        <div class="login-captcha-input">
                            <label class="login-label" for="captcha">Type the characters <span>*</span></label>
                            <input class="form-control login-input" data-captcha-input id="captcha" name="captcha" autocomplete="off" placeholder="Enter code..." required>
                        </div>
                    </div>
                    <?php if ($forgotVisible): ?>
                        <p class="login-forgot"><a href="<?= e(url('forgot.php')) ?>">Forgot password?</a></p>
                    <?php endif; ?>
                    <button class="login-btn" type="submit" <?= $lockedFor > 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-box-arrow-in-right"></i> Log In
                    </button>
                    <p class="login-hint"><i class="bi bi-info-circle"></i> Three failed attempts lock the account for <?= (int) LOCKOUT_T1 ?> seconds.</p>
                </form>

                <p class="login-register">Don't have an account?
                    <a href="<?= e(url('register.php')) ?>" class="<?= $lockedFor > 0 ? 'disabled-link' : '' ?>" <?= $lockedFor > 0 ? 'data-disabled-link aria-disabled="true" tabindex="-1"' : '' ?>>Register</a>
                    <?php if ($lockedFor > 0): ?><span class="login-locked-note">Registration is disabled while the account is locked.</span><?php endif; ?>
                </p>
            </div>
        </section>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
