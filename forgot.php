<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/php/captcha.php';
no_store();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }
    $username = post('username');
    $captchaOk = captcha_verify(post('captcha'));

    if (!$captchaOk) {
        log_event('CAPTCHA_FAILED', $username, null, 'Forgot password CAPTCHA');
        $error = 'CAPTCHA verification failed. Please try again.';
    } elseif ($username === '') {
        $error = 'Enter the username of the account you want to recover.';
    } else {
        $user = find_user($username);
        $_SESSION['reset'] = [
            'id_number' => $user['id_number'] ?? '',
            'username'  => $user['username'] ?? $username,
            'user_id'   => $user ? (int) $user['id'] : null,
            'exists'    => $user !== null,
            'stage'     => 'question',
        ];
        session_regenerate_id(true);
        log_event('RESET_REQUESTED', $username, $user ? (int) $user['id'] : null, 'Forgot Password started');
        redirect('forgot_question.php');
    }
    captcha_refresh();
} else {
    captcha_refresh();
}

$pageTitle = 'Forgot Password';
$headerMode = 'login';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold">Forgot Password</h1>
        <p class="text-secondary">Identify your account, answer your registered question, then verify by OTP.</p>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <div class="card"><div class="card-body">
            <form method="post" action="<?= e(url('forgot.php')) ?>" autocomplete="off">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="username">Username <span class="required">*</span></label>
                    <input class="form-control" id="username" name="username" required>
                </div>
                <div class="captcha-box mb-3">
                    <img data-captcha-image src="<?= e(url('captcha.php')) ?>" alt="CAPTCHA image">
                    <div>
                        <label class="form-label" for="captcha">Type the characters <span class="required">*</span></label>
                        <input class="form-control" data-captcha-input id="captcha" name="captcha" autocomplete="off" required>
                        <button class="btn btn-link btn-sm p-0 mt-1" type="button" data-captcha-refresh><i class="bi bi-arrow-clockwise"></i> New image</button>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Continue</button>
            </form>
        </div></div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
