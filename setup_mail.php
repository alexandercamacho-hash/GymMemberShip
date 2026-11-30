<?php
declare(strict_types=1);

/**
 * One-time Gmail SMTP setup for the local demo.
 * Loopback-only: writes the private config outside the web root and verifies
 * the App Password by sending a real test email before saving.
 */

require_once __DIR__ . '/config/app.php';

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Mail setup is available only from this computer (localhost).');
}

$configPath = 'C:/xampp/secure/flttrack/config.php';
$smtp = $CONFIG['smtp'];
$placeholder = str_contains((string) $smtp['password'], 'YOUR') || str_contains((string) $smtp['username'], 'your.');
$errors = [];

/** @return array{0: bool, 1: string} */
function smtp_test(string $user, string $pass, string $fromName): array
{
    require_once __DIR__ . '/vendor/phpmailer/PHPMailer.php';
    require_once __DIR__ . '/vendor/phpmailer/SMTP.php';
    require_once __DIR__ . '/vendor/phpmailer/Exception.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $user;
        $mail->Password = $pass;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        $mail->Timeout = 20;
        $mail->setFrom($user, $fromName);
        $mail->addAddress($user);
        $mail->isHTML(true);
        $mail->Subject = 'FltTrack mail setup test';
        $mail->Body = '<p>This is a test from your FltTrack project.</p><p>If you can read this, registration OTP emails will work too.</p>';
        $mail->AltBody = 'This is a test from your FltTrack project. Registration OTP emails will work too.';
        $mail->send();
        return [true, ''];
    } catch (PHPMailer\PHPMailer\Exception $e) {
        return [false, trim($mail->ErrorInfo) ?: $e->getMessage()];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }

    $gmail = mb_strtolower(trim(post('gmail')));
    $appPassword = preg_replace('/\s+/', '', post('app_password')) ?? '';
    $fromName = trim(post('from_name')) ?: 'FltTrack Security';

    if (!filter_var($gmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter the full address of the Google account, for example yourname@gmail.com or yourname@school.edu.ph.';
    }
    if (!preg_match('/^[A-Za-z0-9]{16}$/', $appPassword)) {
        $errors[] = 'The App Password must be exactly 16 characters. Paste it from myaccount.google.com/apppasswords (spaces are removed automatically).';
    }
    if (!$errors) {
        [$ok, $detail] = smtp_test($gmail, $appPassword, $fromName);
        if (!$ok) {
            $errors[] = 'Gmail rejected the login: ' . $detail;
        } else {
            $CONFIG['smtp'] = [
                'host'       => 'smtp.gmail.com',
                'port'       => 587,
                'encryption' => 'tls',
                'username'   => $gmail,
                'password'   => $appPassword,
                'from_email' => $gmail,
                'from_name'  => $fromName,
            ];
            $export = "<?php\n// Private FltTrack configuration - never commit this file.\nreturn " . var_export($CONFIG, true) . ";\n";
            if (@file_put_contents($configPath, $export) === false) {
                $errors[] = 'Could not write ' . $configPath . '. Check that the folder exists and is writable by Apache.';
            } else {
                @chmod($configPath, 0600);
                redirect('setup_mail.php?saved=1');
            }
        }
    }
}

$pageTitle = 'Mail setup';
$headerMode = 'guest';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-4" style="max-width: 780px">
    <h1 class="h3 fw-bold mb-2">Google OTP setup</h1>
    <p class="text-secondary">Registration, verification and alert emails use Google SMTP (a Gmail address or a school Google Workspace address). This page saves the account and App Password to the private config outside the web root, then sends a real test email before saving anything.</p>

    <?php if (isset($_GET['saved'])): ?>
        <div class="alert alert-success" role="alert">
            <strong>Saved.</strong> A test email was sent to your Google account. Check the inbox (and Spam). Registration OTP emails will now be delivered.
        </div>
    <?php endif; ?>

    <?php if ($placeholder): ?>
        <div class="alert alert-warning" role="alert">
            <strong>Google mail is not configured yet.</strong>
            The project is still using the sample placeholders, so every email fails with “SMTP Error: Could not authenticate” and no OTP arrives.
            While `DEMO_OTP_ON_SCREEN` is enabled, each OTP page shows the code in a yellow <strong>Demo mode</strong> box so the flow can still be finished.
        </div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endforeach; ?>

    <div class="reg-card p-4 mb-4">
        <h2 class="h6 text-uppercase text-secondary mb-3">Current mail settings</h2>
        <dl class="row mb-0 small">
            <dt class="col-sm-4">SMTP server</dt><dd class="col-sm-8"><?= e($smtp['host']) ?>:<?= (int) $smtp['port'] ?> (<?= e($smtp['encryption']) ?>)</dd>
            <dt class="col-sm-4">Google account</dt><dd class="col-sm-8"><?= $placeholder ? '<span class="text-warning">not set (sample placeholder)</span>' : e($smtp['username']) ?></dd>
            <dt class="col-sm-4">App Password</dt><dd class="col-sm-8"><?= $placeholder ? '<span class="text-warning">not set</span>' : strlen((string) $smtp['password']) . ' characters saved' ?></dd>
            <dt class="col-sm-4">Demo redirect</dt><dd class="col-sm-8"><?= DEMO_MAIL_REDIRECT === '' ? 'off (mail goes to the account address)' : '@flttrack.local → ' . e(DEMO_MAIL_REDIRECT) ?></dd>
        </dl>
    </div>

    <div class="reg-card p-4">
        <h2 class="h5 mb-3">Connect your Google account</h2>
        <ol class="text-secondary small mb-4">
            <li>Sign in to the Google account you want to send from (a personal Gmail or a school Workspace account).</li>
            <li>Turn on <strong>2-Step Verification</strong>: Google Account → Security → 2-Step Verification.</li>
            <li>Open <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>, create an app named <em>FltTrack</em>, and copy the 16-character password.</li>
            <li>Paste it below and click <strong>Save &amp; send test</strong>. Use the App Password, never the normal Gmail password.</li>
        </ol>

        <details class="mb-4">
            <summary class="text-secondary small">Doing it from your phone? Tap for the exact steps</summary>
            <ol class="text-secondary small mt-2 mb-0">
                <li><strong>Android:</strong> Settings → Google → <em>Manage your Google Account</em> → <strong>Security</strong>. <strong>iPhone:</strong> Gmail app → your photo → <em>Manage your Google Account</em> → <strong>Security</strong>.</li>
                <li>Under <em>How you sign in to Google</em>, tap <strong>2-Step Verification</strong>. If it is off, tap <em>Get started</em> and finish the prompts (password + code sent to your phone).</li>
                <li>Open Chrome/Safari on the phone and go to <strong>myaccount.google.com/apppasswords</strong> (sign in again if asked).</li>
                <li>Type the app name <em>FltTrack</em> → <strong>Create</strong>. Google shows a 16-character password in four groups: <code>abcd efgh ijkl mnop</code>.</li>
                <li>Copy it (or write it down), then type/paste it into the App Password box on this page. Spaces are fine.</li>
                <li>Click <strong>Save &amp; send test</strong>; the test email arrives on that same phone. No “App passwords” option means 2-Step Verification is off or a school/Workspace account blocked it.</li>
            </ol>
        </details>
        <form method="post" action="<?= e(url('setup_mail.php')) ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="gmail">Google account email</label>
                <input class="form-control" id="gmail" name="gmail" type="email" value="<?= e($placeholder ? '' : $smtp['username']) ?>" placeholder="yourname@gmail.com or you@school.edu.ph" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="app_password">App Password (16 characters)</label>
                <input class="form-control" id="app_password" name="app_password" type="password" placeholder="abcd efgh ijkl mnop" autocomplete="new-password" required>
                <small class="form-text">Google shows it in four groups with spaces; paste it as-is.</small>
            </div>
            <div class="mb-3">
                <label class="form-label" for="from_name">Sender name</label>
                <input class="form-control" id="from_name" name="from_name" value="<?= e($smtp['from_name']) ?>" maxlength="60">
            </div>
            <button class="btn btn-primary" type="submit">Save &amp; send test</button>
        </form>

        <p class="text-secondary small mt-4 mb-0">
            This page only accepts requests from this computer (127.0.0.1). After setup you can delete <code>setup_mail.php</code>.
            If Gmail still says “Could not authenticate”, delete the App Password and create a new one; school or Workspace accounts may block App Passwords.
        </p>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
