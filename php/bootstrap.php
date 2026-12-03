<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

/* Secrets live outside the web root. Fall back to the committed sample. */
$secureConfig = 'C:/xampp/secure/flttrack/config.php';
$sampleConfig = dirname(__DIR__) . '/config.sample.php';
$CONFIG = is_file($secureConfig) ? require $secureConfig : require $sampleConfig;

define('APP_NAME',       $CONFIG['app']['name']);
define('PROSPECT_NAME',  $CONFIG['app']['prospect_name']);
define('STUDENT_NAME',   $CONFIG['app']['student_name']);
define('COPYRIGHT_YEAR', (int) $CONFIG['app']['copyright_year']);
define('BASE_URL',       '/GymMembership');

/* Fixed security settings — updated handout section 2.3. No seed, no formulas. */
define('MIN_USERNAME_LEN',     6);   // characters
define('MAX_USERNAME_LEN',     20);  // characters
define('MIN_PASSWORD_LEN',     8);   // characters (max stays 64)
define('MAX_NAME_LEN',         50);  // characters, each name field
define('FORGOT_LINK_FAILURES', 2);   // failed log-ins before the link appears
define('LOCKOUT_T1',           15);  // seconds, after 3 failures
define('LOCKOUT_T2',           30);  // seconds, after 6 failures
define('LOCKOUT_T3',           60);  // seconds, after 9 failures
define('OTP_EXPIRY_MIN',       5);   // minutes
define('IDLE_TIMEOUT_MIN',     15);  // minutes
define('IP_BLOCK_THRESHOLD',   10);  // failures in 10 minutes, any account

/* ---------------------------------------------------------------
 * DEMO/TEST SWITCH — the dashboard stays usable for DEMO_GRACE_SECONDS,
 * then the "Session ending" card counts down DEMO_SESSION_SECONDS and
 * signs the user out. Total demo time = grace + countdown. Set both to 0
 * to use the graded 15-minute idle timeout only.
 * ------------------------------------------------------------- */
define('DEMO_GRACE_SECONDS',   10);
define('DEMO_SESSION_SECONDS', 10);

/* ---------------------------------------------------------------
 * OTP DEMO FALLBACK — when the email cannot be sent (for example the
 * Gmail App Password is not configured yet), the 6-digit code is shown
 * on the OTP page instead. Set to false once setup_mail.php works, so
 * the code only ever travels by email.
 * ------------------------------------------------------------- */
define('DEMO_OTP_ON_SCREEN', false);

/* Demo only: remove the 60-second cooldown and 3-per-15-minute cap on OTP
 * resends so the same email can be sent to again and again during a demo.
 * Set to false for the graded run to restore the documented limits. */
define('DEMO_UNLIMITED_OTP_RESEND', true);

/* Demo only: the seeded demo rows use @flttrack.local inboxes that cannot
 * receive real mail. Redirect those messages to one real inbox. Leave ''
 * to deliver to the address stored on the account. */
define('DEMO_MAIL_REDIRECT', 'alexander.camacho@csucc.edu.ph');

function idle_timeout_seconds(): int
{
    return IDLE_TIMEOUT_MIN * 60;
}

/** Seconds remaining before the "Session ending" card appears. */
function demo_grace_left(): int
{
    if (DEMO_SESSION_SECONDS <= 0) {
        return 0;
    }
    if (empty($_SESSION['demo_start'])) {
        return DEMO_GRACE_SECONDS;
    }
    return max(0, DEMO_GRACE_SECONDS - (time() - (int) $_SESSION['demo_start']));
}

/** Seconds left in the current session (demo countdown or full idle limit). */
function session_seconds_left(): int
{
    if (DEMO_SESSION_SECONDS <= 0) {
        return idle_timeout_seconds();
    }
    if (empty($_SESSION['demo_start'])) {
        return DEMO_SESSION_SECONDS;
    }
    $elapsed = time() - (int) $_SESSION['demo_start'];
    $countdownElapsed = max(0, $elapsed - DEMO_GRACE_SECONDS);
    return max(0, DEMO_SESSION_SECONDS - $countdownElapsed);
}

define('DB_HOST', $CONFIG['db']['host']);
define('DB_NAME', $CONFIG['db']['name']);
define('DB_USER', $CONFIG['db']['user']);
define('DB_PASS', $CONFIG['db']['pass']);

define('SMTP_HOST', $CONFIG['smtp']['host']);
define('SMTP_PORT', (int) $CONFIG['smtp']['port']);
define('SMTP_ENCRYPTION', $CONFIG['smtp']['encryption']);
define('SMTP_USER', $CONFIG['smtp']['username']);
define('SMTP_PASS', $CONFIG['smtp']['password']);
define('SMTP_FROM_EMAIL', $CONFIG['smtp']['from_email']);
define('SMTP_FROM_NAME', $CONFIG['smtp']['from_name']);

define('CAPTCHA_SITE_KEY', $CONFIG['recaptcha']['site_key']);
define('CAPTCHA_SECRET_KEY', $CONFIG['recaptcha']['secret_key']);
define('ENCRYPTION_KEY', $CONFIG['encryption']['key']);

define('ERROR_LOG_PATH', 'C:/xampp/secure/flttrack/error.log');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/encryption.php';
require_once __DIR__ . '/logging.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/otp.php';
require_once __DIR__ . '/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('FLTSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => false,
    ]);
    session_start();
}

/* Defence in depth: headers also sent in .htaccess. */
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
