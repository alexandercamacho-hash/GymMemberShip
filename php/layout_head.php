<?php
/** Shared page head. Expected: $pageTitle, $headerMode ('guest'|'login'|'register'|'user'), $activeNav optional. */
$pageTitle = $pageTitle ?? APP_NAME;
$headerMode = $headerMode ?? 'guest';
$activeNav = $activeNav ?? '';
/* Pages such as forgot_otp.php already set $user from the database; keep it. */
$user = $user ?? current_user();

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
<body class="<?= $headerMode === 'user' ? 'app-body' : 'public-body' ?><?= !empty($loginLayout) ? ' login-body' : '' ?>"
      data-idle-seconds="<?= (int) idle_timeout_seconds() ?>"
      data-session-left="<?= (int) session_seconds_left() ?>"
      data-demo-seconds="<?= (int) DEMO_SESSION_SECONDS ?>"
      data-demo-grace="<?= (int) demo_grace_left() ?>"
      data-demo-arm-url="<?= e(url('demo_arm.php')) ?>"
      data-logout-url="<?= e(url('logout.php?timeout=1')) ?>">
<?php if ($headerMode !== 'user'): ?>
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
