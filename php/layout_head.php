<?php
/** Shared page head. Expected: $pageTitle, $headerMode ('guest'|'login'|'register'|'user'), $activeNav optional. */
$pageTitle = $pageTitle ?? APP_NAME;
$headerMode = $headerMode ?? 'guest';
$activeNav = $activeNav ?? '';
$homeLayout = $homeLayout ?? false;
/* Pages such as forgot_otp.php already set $user from the database; keep it. */
$user = $user ?? current_user();
$homeDashboard = ($user && ($user['role'] ?? '') === 'admin') ? 'admin/index.php' : 'member/index.php';
$bodyClass = $homeLayout ? 'public-body home-body' : ($headerMode === 'user' ? 'app-body' : 'public-body');

$links = match ($headerMode) {
    'login'    => [['Home', url('index.php')], ['Register', url('register.php')]],
    'register' => [['Home', url('index.php')], ['Log-in', url('login.php')]],
    'user'     => [['Home', url('index.php')], ['Log-out', url('logout.php')]],
    default    => [['Home', url('index.php')], ['Register', url('register.php')], ['Log-in', url('login.php')]],
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(PROSPECT_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('css/app.css')) ?>?v=<?= filemtime(__DIR__ . '/../css/app.css') ?>" rel="stylesheet">
</head>
<body class="<?= $bodyClass ?><?= !empty($loginLayout) ? ' login-body' : '' ?>"
      data-idle-seconds="<?= (int) idle_timeout_seconds() ?>"
      data-session-left="<?= (int) session_seconds_left() ?>"
      data-demo-seconds="<?= (int) DEMO_SESSION_SECONDS ?>"
      data-demo-grace="<?= (int) demo_grace_left() ?>"
      data-demo-arm-url="<?= e(url('demo_arm.php')) ?>"
      data-logout-url="<?= e(url('logout.php?timeout=1')) ?>">
<?php if ($homeLayout): ?>
<header class="site-header home-header">
    <a class="home-brand" href="<?= e(url('index.php')) ?>" aria-label="FltTrack home">
        <span class="home-brand-mark" aria-hidden="true">
            <svg viewBox="0 0 44 44" fill="currentColor">
                <rect x="4" y="20" width="5" height="8" rx="2.5"/>
                <rect x="11" y="14" width="5" height="20" rx="2.5"/>
                <rect x="18" y="8" width="5" height="32" rx="2.5"/>
                <rect x="25" y="14" width="5" height="20" rx="2.5"/>
                <rect x="32" y="20" width="5" height="8" rx="2.5"/>
            </svg>
        </span>
        <span class="home-brand-word">Flt<span>Track</span></span>
    </a>
    <nav class="home-nav" aria-label="Main navigation">
        <a class="home-nav-link active" href="<?= e(url('index.php')) ?>" aria-label="Home" aria-current="page"><i class="bi bi-house-door-fill"></i><span>Home</span></a>
        <?php if ($headerMode === 'user'): ?>
            <a class="home-nav-link" href="<?= e(url($homeDashboard)) ?>" aria-label="Dashboard"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
            <a class="home-nav-link" href="<?= e(url('logout.php')) ?>" aria-label="Log out"><i class="bi bi-box-arrow-right"></i><span>Log out</span></a>
        <?php else: ?>
            <a class="home-nav-link" href="<?= e(url('register.php')) ?>" aria-label="Register"><i class="bi bi-bar-chart-fill"></i><span>Register</span></a>
            <a class="home-nav-link" href="<?= e(url('login.php')) ?>" aria-label="Log in"><i class="bi bi-person-fill"></i><span>Log in</span></a>
        <?php endif; ?>
    </nav>
    <div class="home-header-tagline">Stronger <b>&middot;</b> Healthier <b>&middot;</b> Happier</div>
</header>
<?php elseif ($headerMode !== 'user'): ?>
<div class="prospect-name"><?= e(PROSPECT_NAME) ?></div>
<header class="site-header<?= !empty($loginLayout) ? ' auth-header' : '' ?>">
    <a class="site-brand" href="<?= e(url('index.php')) ?>">
        <span class="brand-mark"><i class="bi bi-lightning-charge-fill"></i></span>
        <span>Flt<span>Track</span></span>
    </a>
    <?php if (!empty($loginLayout)): ?>
        <div class="header-system"><?= e(PROSPECT_NAME) ?></div>
    <?php endif; ?>
    <nav class="header-links">
        <?php foreach ($links as [$label, $href]): ?>
            <a href="<?= e($href) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<?php endif; ?>
<?php if ($headerMode === 'user'): ?>
    <div id="idle-warning" class="alert alert-warning d-none mb-0 text-center" role="alert">
        Your session will expire in one minute. Stay active to continue.
    </div>
    <div id="session-overlay" class="session-overlay d-none" aria-live="polite">
        <div class="session-card" role="dialog" aria-modal="true" aria-labelledby="session-title">
            <div class="session-head">
                <h2 class="session-title" id="session-title">Session ending</h2>
            </div>
            <div class="session-body">
                <p class="session-text">Your session will end automatically to protect your account. You will be signed out in:</p>
                <div class="session-count">
                    <span id="session-seconds"><?= (int) session_seconds_left() ?></span>
                    <span class="session-unit">seconds</span>
                </div>
                <div class="session-progress" role="progressbar" aria-label="Time remaining"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="100">
                    <span id="session-bar"></span>
                </div>
                <p class="session-note">Any unsaved changes may be lost. You can sign out immediately if you are finished.</p>
            </div>
            <div class="session-foot">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Protected by FltTrack Security</span>
                <button type="button" class="btn btn-sm btn-outline-light ms-auto" id="session-logout">Sign out now</button>
            </div>
        </div>
    </div>
<?php endif; ?>
