<?php
declare(strict_types=1);

/* Static security checks that need neither MySQL nor a web server. */
$root = dirname(__DIR__);
$pass = 0;
$fail = 0;

function check_security(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  $name\n";
        return;
    }
    $fail++;
    echo "FAIL  $name";
    if ($detail !== '') {
        echo '  -- ' . $detail;
    }
    echo "\n";
}

function file_text(string $path): string
{
    return is_file($path) ? (string) file_get_contents($path) : '';
}

function contains_all(string $text, array $needles): bool
{
    foreach ($needles as $needle) {
        if (!str_contains($text, $needle)) {
            return false;
        }
    }
    return true;
}

$required = [
    '.htaccess', '.gitignore', 'config.sample.php', 'php/bootstrap.php',
    'php/validation.php', 'php/auth.php', 'php/logging.php', 'php/encryption.php',
    'database/gym_membership.sql', 'database/migrations/001_security_indexes.sql', 'docs/13-testing-guide.md', 'tests/validation_test.php',
];
foreach ($required as $relative) {
    check_security('required file exists: ' . $relative, is_file($root . '/' . $relative));
}

$htaccess = file_text($root . '/.htaccess');
check_security('directory listing is disabled', str_contains($htaccess, 'Options -Indexes'));
check_security('config and secret files are denied', str_contains($htaccess, 'config\\.php') && str_contains($htaccess, 'Require all denied'));
check_security('sensitive folders are routed to 404', contains_all($htaccess, ['config|includes|database|scripts|secure', 'R=404']));

$bootstrap = file_text($root . '/php/bootstrap.php');
check_security('session cookie is HttpOnly', str_contains($bootstrap, "'httponly' => true"));
check_security('session cookie is SameSite=Lax', str_contains($bootstrap, "'samesite' => 'Lax'"));
check_security('login regenerates the session ID', str_contains(file_text($root . '/php/auth.php'), 'session_regenerate_id(true)'));
check_security('framing is denied', str_contains($bootstrap, "X-Frame-Options: DENY"));
check_security('MIME sniffing is disabled', str_contains($bootstrap, "X-Content-Type-Options: nosniff"));
check_security('referrer leakage is limited', str_contains($bootstrap, "Referrer-Policy: no-referrer"));
check_security('error log is outside the web root', str_contains($bootstrap, "C:/xampp/secure/flttrack/error.log"));

$gitignore = file_text($root . '/.gitignore');
check_security('config.php is ignored by Git', str_contains($gitignore, 'config.php'));
check_security('secure folder is ignored by Git', str_contains($gitignore, 'secure/'));
check_security('vendor folder is ignored by Git', str_contains($gitignore, 'vendor/'));

$sample = file_text($root . '/config.sample.php');
check_security('sample config has no real App Password', str_contains($sample, 'YOUR_16_CHAR_APP_PASSWORD'));
check_security('sample config has no real encryption key', str_contains($sample, 'BASE64_32_BYTE_KEY_HERE'));
check_security('sample student name is still a placeholder', str_contains($sample, 'YOUR FULL NAME'));

$sql = file_text($root . '/database/gym_membership.sql');
foreach (['users', 'security_answers', 'otps', 'otp_resends', 'password_history', 'activity_log', 'security_flags', 'ip_blocks'] as $table) {
    check_security('schema creates table: ' . $table, str_contains($sql, 'CREATE TABLE ' . $table));
}
check_security('security flags are unique per day and target', str_contains($sql, 'UNIQUE KEY uq_flag (pattern, target, flag_date)'));
check_security('activity log has event and IP indexes', str_contains($sql, 'idx_event_time') && str_contains($sql, 'idx_ip_time'));
check_security('security index migration exists', is_file($root . '/database/migrations/001_security_indexes.sql'));
$migration = file_text($root . '/database/migrations/001_security_indexes.sql');
foreach (['idx_users_locked_until', 'idx_users_status', 'idx_security_flags_date', 'idx_otps_user_purpose', 'idx_resends_user_purpose', 'idx_password_history_user', 'idx_activity_created'] as $index) {
    check_security('index is in the base schema and migration: ' . $index, str_contains($sql, $index) && str_contains($migration, $index));
}

$badPatterns = [
    'md5(' => 'MD5 is not acceptable for passwords or OTPs',
    'sha1(' => 'SHA-1 is not acceptable for passwords or OTPs',
    'eval(' => 'eval() is forbidden',
    'PDO::ATTR_EMULATE_PREPARES => true' => 'emulated prepares are disabled in this project',
    'display_errors = On' => 'display_errors must stay off',
];
$phpFiles = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    if ($path === __FILE__) {
        continue;
    }
    if (str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) || str_contains($path, DIRECTORY_SEPARATOR . '_piptmp' . DIRECTORY_SEPARATOR)) {
        continue;
    }
    $phpFiles[] = $path;
    $text = (string) file_get_contents($path);
    foreach ($badPatterns as $pattern => $why) {
        check_security('no forbidden pattern in ' . substr($path, strlen($root) + 1) . ': ' . $pattern, !str_contains($text, $pattern), $why);
    }
}
check_security('PHP source files were scanned', count($phpFiles) > 20, 'found ' . count($phpFiles));

check_security('validation and lockout tests exist', is_file($root . '/tests/validation_test.php') && is_file($root . '/tests/lockout_policy_test.php'));

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
