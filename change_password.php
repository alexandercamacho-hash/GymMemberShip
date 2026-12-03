<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$reset = $_SESSION['reset'] ?? null;
if (!is_array($reset) || ($reset['stage'] ?? '') !== 'change') {
    set_flash('warning', 'Direct access is not allowed. Complete Forgot Password first.');
    redirect('forgot.php');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['repassword'] ?? '');

    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $rule = password_rules_error($password);
        if ($rule !== null) {
            $error = $rule;
        } elseif (password_was_used($password, $reset['id_number'])) {
            $error = 'You cannot reuse a recent password.';
        } else {
            $stmt = db()->prepare('UPDATE users SET password = :hash WHERE id_number = :id');
            $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $reset['id_number']]);

            $stmt = db()->prepare('INSERT INTO password_history (id_number, password_hash) VALUES (:id, :hash)');
            $stmt->execute(['id' => $reset['id_number'], 'hash' => password_hash($password, PASSWORD_DEFAULT)]);

            $stmt = db()->prepare('UPDATE otps SET consumed = 1 WHERE id_number = :id AND purpose = :purpose');
            $stmt->execute(['id' => $reset['id_number'], 'purpose' => 'reset']);

            unset($_SESSION['reset'], $_SESSION['pending']);
            session_regenerate_id(true);

            log_event('PASSWORD_CHANGED', $reset['username'], $reset['user_id'], 'Reset flow completed');
            $stmt = db()->prepare('SELECT email FROM users WHERE id_number = :id');
            $stmt->execute(['id' => $reset['id_number']]);
            send_alert_email(
                SMTP_FROM_EMAIL,
                'Your password was changed',
                'Your FltTrack password was successfully changed at <strong>' . pht_now() . ' PHT</strong>.' .
                '<br>IP address: <strong>' . e(client_ip()) . '</strong><br>Device: <strong>' . e(user_agent()) . '</strong>' .
                '<br>If this was not you, <a href="' . e(url('forgot.php')) . '">reset your password now</a>.',
                $reset['username'], $reset['user_id']
            );
            send_mail(
                $stmt->fetchColumn(),
                'Your password was changed',
                email_template('Password Changed', '<p>Your FltTrack password was changed at ' . pht_now() . ' PHT.</p><p>If this was not you, reset your password immediately.</p>'),
                $reset['username'], $reset['user_id']
            );
            $success = true;
        }
    }
}

$pageTitle = 'Change Password';
$headerMode = 'login';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <div class="form-card">
        <h1 class="fw-bold"><?= $success ? 'Password Changed' : 'Change Password' ?></h1>
        <?php if ($success): ?>
            <div class="alert alert-success alert-static d-flex align-items-start gap-2" role="status">
                <i class="bi bi-check-circle-fill fs-5 lh-1"></i>
                <div>
                    <strong>Password changed successfully.</strong>
                    <div class="small mt-1">You can now sign in using your new password.</div>
                </div>
            </div>
            <a class="btn btn-primary" href="<?= e(url('login.php')) ?>"><i class="bi bi-box-arrow-in-right"></i> Go to Log In</a>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <div class="card"><div class="card-body">
                <?php // Re-check because a successful POST clears the reset token. ?>
                <form method="post" action="<?= e(url('change_password.php')) ?>" autocomplete="off">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="password">Enter Password <span class="required">*</span></label>
                        <div class="input-group">
                            <input class="form-control" id="password" name="password" type="password" required>
                            <button class="btn btn-outline-light eye-toggle" type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="strength-bar"><span id="strength-bar"></span></div>
                        <span id="strength-text" class="field-error"></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="repassword">Re-enter Password <span class="required">*</span></label>
                        <div class="input-group">
                            <input class="form-control" id="repassword" name="repassword" type="password" required>
                            <button class="btn btn-outline-light eye-toggle" type="button" data-toggle-password="repassword" aria-label="Show password" aria-pressed="false" title="Show password"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit">Change Password</button>
                </form>
            </div></div>
        <?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
