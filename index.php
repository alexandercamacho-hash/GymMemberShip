<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
no_store();

$pageTitle = 'Home';
$homeLayout = true;
$headerMode = is_logged_in() ? 'user' : 'guest';
$homeUser = current_user();
$user = $homeUser;
$dashboardHref = ($homeUser && ($homeUser['role'] ?? '') === 'admin') ? 'admin/index.php' : 'member/index.php';
$memberHome = $homeUser ? url($dashboardHref) : url('register.php');
$loginHome = $homeUser ? url($dashboardHref) : url('login.php');
include __DIR__ . '/php/layout_head.php';
?>
<main class="home-main">
    <section class="home-hero-wrap">
        <div class="home-hero">
            <div class="home-hero-media" aria-hidden="true"><img src="<?= e(url('assets/home-hero.jpg')) ?>" alt=""></div>
            <div class="home-hero-content">
                <div class="home-eyebrow">FltTrack Gym Membership System</div>
                <h1 class="home-hero-title">Your fitness journey <span class="accent">starts here.</span></h1>
                <p class="home-hero-subtitle">Train harder, live stronger. Join FltTrack and take control of your fitness goals today.</p>
                <div class="home-hero-actions">
                    <?php if ($homeUser): ?>
                        <a class="home-btn home-btn-primary" href="<?= e(url($dashboardHref)) ?>"><i class="bi bi-grid-1x2-fill"></i> Go to Dashboard <i class="bi bi-arrow-right"></i></a>
                        <a class="home-btn home-btn-ghost" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right"></i> Log out</a>
                    <?php else: ?>
                        <a class="home-btn home-btn-primary" href="<?= e(url('register.php')) ?>"><i class="bi bi-person-plus-fill"></i> Register Now <i class="bi bi-arrow-right"></i></a>
                        <a class="home-btn home-btn-ghost" href="<?= e(url('login.php')) ?>"><i class="bi bi-box-arrow-in-right"></i> Log In</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="home-feature-grid">
            <a class="home-feature feature-protected" href="<?= e($loginHome) ?>" aria-label="Protected accounts">
                <span class="home-feature-icon"><i class="bi bi-shield-lock-fill"></i></span>
                <span class="home-feature-copy"><strong>Protected Accounts</strong><span>Secure and reliable access for all members.</span></span>
                <span class="home-feature-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
            </a>
            <a class="home-feature feature-workouts" href="<?= e($memberHome) ?>" aria-label="Workouts and calories">
                <span class="home-feature-icon"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="1.5" y="9" width="3" height="6" rx="1"/><rect x="4.5" y="6.5" width="3" height="11" rx="1"/><rect x="7.5" y="10.4" width="9" height="3.2" rx="1"/><rect x="16.5" y="6.5" width="3" height="11" rx="1"/><rect x="19.5" y="9" width="3" height="6" rx="1"/></svg></span>
                <span class="home-feature-copy"><strong>Workouts &amp; Calories</strong><span>Track your workouts and burn calories effectively.</span></span>
                <span class="home-feature-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
            </a>
            <a class="home-feature feature-progress" href="<?= e($memberHome) ?>" aria-label="Progress monitoring">
                <span class="home-feature-icon"><i class="bi bi-graph-up-arrow"></i></span>
                <span class="home-feature-copy"><strong>Progress Monitoring</strong><span>Monitor your progress and reach new goals.</span></span>
                <span class="home-feature-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
    </section>
</main>
<?php include __DIR__ . '/php/layout_foot.php'; ?>
