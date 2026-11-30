<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

/**
 * Single mail gateway. Returns true on success; failures are written to the
 * private error log and to the activity log (ALERT_EMAIL_FAILED).
 */
/** Where a message really goes: demo @flttrack.local inboxes are redirected. */
function mail_recipient(string $to): string
{
    if (DEMO_MAIL_REDIRECT !== '' && str_ends_with(mb_strtolower(trim($to)), '@flttrack.local')) {
        return DEMO_MAIL_REDIRECT;
    }
    return $to;
}

function send_mail(string $to, string $subject, string $body, ?string $username = null, ?int $userId = null, bool $logAlert = true): bool
{
    $intended = $to;
    $to = mail_recipient($to);
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;
        $mail->Timeout    = 15;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $body));

        $mail->send();
        if ($logAlert) {
            log_event('ALERT_EMAIL_SENT', $username, $userId, $subject . ' -> ' . $to . ($to !== $intended ? ' (redirected from ' . $intended . ')' : ''));
        }
        return true;
    } catch (MailException $e) {
        $message = 'Mail failed: ' . $mail->ErrorInfo;
        error_log($message, 3, ERROR_LOG_PATH);
        log_event('ALERT_EMAIL_FAILED', $username, $userId, mb_substr($message, 0, 500));
        return false;
    }
}

/** Human-readable email wrapper with the required prospect/ownership footer. */
function email_template(string $title, string $content): string
{
    $year = COPYRIGHT_YEAR;
    $name = e(STUDENT_NAME);
    $prospect = e(PROSPECT_NAME);

    return <<<HTML
<!doctype html><html><body style="margin:0;background:#070d16;font-family:Arial,sans-serif;color:#e8eef7">
<div style="max-width:600px;margin:auto;padding:32px">
  <h1 style="color:#2b7fff;margin:0 0 20px">FltTrack Security</h1>
  <h2>{$title}</h2>
  <div style="line-height:1.6">{$content}</div>
  <hr style="border:0;border-top:1px solid #1d2b40;margin:28px 0">
  <small style="color:#8fa2bd">This is an automated message from {$prospect}. Do not reply.<br>
  &copy; {$year} {$name}. All rights reserved.</small>
</div></body></html>
HTML;
}

function send_otp_email(string $email, string $code, int $minutes, string $purpose, ?string $username = null, ?int $userId = null): bool
{
    $label = ucfirst($purpose);
    $body = email_template(
        "Your {$label} OTP",
        "<p>Your one-time password is:</p><p style=\"font-size:28px;font-weight:bold;letter-spacing:6px;color:#2b7fff\">{$code}</p>" .
        "<p>It expires in <strong>{$minutes} minutes</strong> and can be used once. Never share this code.</p>"
    );
    return send_mail($email, "FltTrack {$label} OTP: {$code}", $body, $username, $userId, false);
}

function send_alert_email(string $subject, string $message, ?string $username = null, ?int $userId = null): bool
{
    return send_mail(SMTP_FROM_EMAIL, $subject, email_template('Security Alert', "<p>{$message}</p>"), $username, $userId);
}
