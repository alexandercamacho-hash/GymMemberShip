<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$pageTitle = 'Home';
$headerMode = is_logged_in() ? 'user' : 'guest';
include __DIR__ . '/php/layout_head.php';
?>
<main class="container py-5">
    <section class="hero">
        <div class="hero-kicker">TRAIN HARDER, LIVE STRONGER.</div>
        <h1 class="hero-tagline">Your fitness journey starts here.</h1>
        <p class="hero-subtitle">FltTrack keeps your membership, workouts, progress and account security in one protected place.</p>
        <div class="hero-actions">
            <a class="btn btn-primary px-4" href="<?= e(url('register.php')) ?>">Register here</a>
            <a class="btn btn-outline-light px-4" href="<?= e(url('login.php')) ?>">Log-in</a>
        </div>
    </section>
    <div class="row g-3">
        <div class="col-md-4"><div class="dashboard-card"><h2><i class="bi bi-shield-lock"></i> Protected accounts</h2><p class="text-secondary mb-0">Verification, OTP, lockout and alerts on every sign-in.</p></div></div>
        <div class="col-md-4"><div class="dashboard-card"><h2><i class="bi bi-lightning-charge"></i> Workouts &amp; calories</h2><p class="text-secondary mb-0">Check in, check out and see every session in your history.</p></div></div>
        <div class="col-md-4"><div class="dashboard-card"><h2><i class="bi bi-bar-chart-line"></i> Progress monitoring</h2><p class="text-secondary mb-0">Admins watch the activity log and automated attack flags.</p></div></div>
    </div>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
