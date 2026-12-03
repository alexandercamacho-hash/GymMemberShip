<?php
declare(strict_types=1);

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && current_user() !== null;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_user(string $identity): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = :by_username OR email = :by_email LIMIT 1');
    $stmt->execute(['by_username' => mb_strtolower($identity), 'by_email' => mb_strtolower($identity)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_login(): void
{
    no_store();
    $user = current_user();

    if ($user === null) {
        header('Location: ' . url('login.php'));
        exit;
    }
    if ($user['status'] !== 'active') {
        session_destroy();
        header('Location: ' . url('login.php?inactive=1'));
        exit;
    }

    /* The browser arms the demo clock when the countdown card appears, so a
       slow page load cannot eat part of the 10 seconds. If JavaScript never
       arms it, fall back to the first dashboard view. */
    if (DEMO_SESSION_SECONDS > 0 && empty($_SESSION['demo_start'])) {
        if (empty($_SESSION['demo_seen_at'])) {
            $_SESSION['demo_seen_at'] = time();
        } elseif (time() - (int) $_SESSION['demo_seen_at'] >= DEMO_SESSION_SECONDS) {
            $_SESSION['demo_start'] = (int) $_SESSION['demo_seen_at'];
        }
    }

    $reason = session_expiry_reason();
    if ($reason !== null) {
        log_event('SESSION_TIMEOUT', $user['username'], (int) $user['id'],
            $reason === 'demo' ? 'Demo limit: ' . DEMO_GRACE_SECONDS . 's dashboard + ' . DEMO_SESSION_SECONDS . 's countdown' : 'Idle over ' . IDLE_TIMEOUT_MIN . ' minutes');
        destroy_session();
        redirect('login.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Why the session must end, or null when it is still valid.
 * 'demo' when the fixed demo lifetime is reached (counts clicking too),
 * 'idle' when the graded idle timeout is exceeded.
 */
function session_expiry_reason(): ?string
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $now = time();
    if (DEMO_SESSION_SECONDS > 0) {
        if (empty($_SESSION['demo_start'])) {
            return null; // not armed yet; demo_arm.php starts the clock
        }
        $start = (int) $_SESSION['demo_start'];
        return ($now - $start >= DEMO_GRACE_SECONDS + DEMO_SESSION_SECONDS) ? 'demo' : null;
    }
    $last = (int) ($_SESSION['last_activity'] ?? $now);
    return ($now - $last > idle_timeout_seconds()) ? 'idle' : null;
}

function require_role(string $role): void
{
    $user = current_user();
    if ($user === null || $user['role'] !== $role) {
        log_event('ADMIN_ACCESS_DENIED', $user['username'] ?? null, $user['id'] ?? null, 'Tried to open admin dashboard');
        http_response_code(403);
        no_store();
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Access denied</title>';
        echo '<link href="' . e(url('css/app.css')) . '" rel="stylesheet"></head><body class="denied-page">';
        echo '<div class="denied-card"><h1>Access denied</h1><p>You are not allowed to view this page.</p>';
        echo '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Back to Home</a></div></body></html>';
        exit;
    }
}

function dashboard_url(): string
{
    $user = current_user();
    return $user && $user['role'] === 'admin' ? 'admin/index.php' : 'member/index.php';
}

function create_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['login_time'] = time();
    unset($_SESSION['demo_start'], $_SESSION['demo_seen_at'], $_SESSION['pending'], $_SESSION['failed_count'], $_SESSION['old']);

    $stmt = db()->prepare('UPDATE users SET last_login = NOW(), failed_attempts = 0, locked_until = NULL WHERE id = :id');
    $stmt->execute(['id' => $user['id']]);
}

function destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/** Seconds for this failure count, or null when the count is not a lockout tier. */
function lockout_seconds_for_failures(int $failures): ?int
{
    return match ($failures) {
        3 => LOCKOUT_T1,
        6 => LOCKOUT_T2,
        9 => LOCKOUT_T3,
        default => null,
    };
}

/** Record a failed password/OTP/answer attempt and apply the lockout tiers + IP block. */
function record_failed_login(string $typedUsername, ?array $user): ?int
{
    $pdo = db();
    $remaining = null;
    log_event('LOGIN_FAILED', $typedUsername, $user['id'] ?? null, 'Wrong username or password');

    if ($user) {
        /* Start a fresh three-attempt window once the previous lock has expired.
           Without this, a fourth failure kept failed_attempts at 3 while no lock
           was active, so the page showed "No attempts left" with no countdown. */
        $stmt = $pdo->prepare('SELECT failed_attempts, locked_until FROM users WHERE id = :id');
        $stmt->execute(['id' => $user['id']]);
        $state = $stmt->fetch() ?: ['failed_attempts' => 0, 'locked_until' => null];
        $count = (int) $state['failed_attempts'];
        $lockExpired = !empty($state['locked_until']) && strtotime($state['locked_until']) <= time();
        if ($count >= 3 && (empty($state['locked_until']) || $lockExpired)) {
            $stmt = $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id');
            $stmt->execute(['id' => $user['id']]);
            $count = 0;
        }

        $stmt = $pdo->prepare('UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = :id');
        $stmt->execute(['id' => $user['id']]);

        $stmt = $pdo->prepare('SELECT failed_attempts FROM users WHERE id = :id');
        $stmt->execute(['id' => $user['id']]);
        $count = (int) $stmt->fetchColumn();

        $remaining = $count < 3 ? 3 - $count : 0;
        $seconds = lockout_seconds_for_failures($count);
        if ($seconds !== null) {
            $stmt = $pdo->prepare('UPDATE users SET locked_until = DATE_ADD(NOW(), INTERVAL :secs SECOND) WHERE id = :id');
            $stmt->bindValue(':secs', $seconds, PDO::PARAM_INT);
            $stmt->bindValue(':id', $user['id'], PDO::PARAM_INT);

            log_event('LOCKOUT_TIER_' . ($count === 3 ? 1 : ($count === 6 ? 2 : 3)), $user['username'], (int) $user['id'], "$count failures; locked $seconds seconds");
            send_alert_email(
                (string) $user['email'],
    'Failed sign-in attempts on your account',
                "Someone tried to log in to your FltTrack account and failed <strong>$count times</strong> at <strong>" . pht_now() . ' PHT</strong>.' .
    "<br>The account is temporarily locked for <strong>$seconds seconds</strong>." .
                '<br>IP address: <strong>' . e(client_ip()) . '</strong><br>Device: <strong>' . e(user_agent()) . '</strong>' .
                '<br>If this was not you, <a href="' . e(url('forgot.php')) . '">reset your password now</a>.',
                $user['username'], (int) $user['id']
            );

            /* SMTP can take several seconds. Start the tier clock after the alert
               so the login page always shows the full 15-second countdown. */
            $stmt->execute();
        }
    }

    $failures = ip_failure_count(client_ip());
    if ($failures >= IP_BLOCK_THRESHOLD && !is_ip_blocked(client_ip())) {
        block_ip(client_ip(), $failures);
    }

    return $remaining;
}

function lock_remaining(?array $user): int
{
    if (!$user || empty($user['locked_until'])) {
        return 0;
    }
    return max(0, strtotime($user['locked_until']) - time());
}

/** How many failures the visitor has made this session (for Forgot link). */
function session_failure_count(): int
{
    return (int) ($_SESSION['failed_count'] ?? 0);
}

function bump_session_failures(): void
{
    $_SESSION['failed_count'] = session_failure_count() + 1;
}
