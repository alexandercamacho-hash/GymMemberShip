<?php
/** Sidebar and top bar for authenticated pages. Expects $activeNav and $user. */
$navItems = $user && $user['role'] === 'admin'
    ? [
        ['dashboard', 'Dashboard', 'bi-grid-1x2-fill', 'admin/index.php'],
        ['monitor', 'Monitoring', 'bi-shield-lock-fill', 'admin/monitor.php'],
        ['members', 'Members', 'bi-people-fill', 'admin/members.php'],
        ['plans', 'Plans', 'bi-card-list', 'admin/plans.php'],
        ['payments', 'Payments', 'bi-cash-stack', 'admin/payments.php'],
        ['settings', 'Settings', 'bi-gear-fill', 'admin/settings.php'],
        ['logout', 'Logout', 'bi-box-arrow-right', 'logout.php'],
      ]
    : [
        ['dashboard', 'Home', 'bi-house-door-fill', 'member/index.php'],
        ['workouts', 'Workouts', 'bi-heart-pulse', 'member/attendance.php'],
        ['progress', 'Progress', 'bi-bar-chart-line-fill', 'member/membership.php'],
        ['nutrition', 'Nutrition', 'bi-apple', 'member/nutrition.php'],
        ['settings', 'Settings', 'bi-gear-fill', 'member/profile.php'],
        ['logout', 'Logout', 'bi-box-arrow-right', 'logout.php'],
      ];

$isAdmin = $user && $user['role'] === 'admin';
$homeHref = $isAdmin ? 'admin/index.php' : 'member/index.php';
$profileHref = $isAdmin ? 'admin/settings.php' : 'member/profile.php';
$notifyHref = $isAdmin ? 'admin/payments.php' : 'member/payments.php';
$fullName = trim((string) ($user['full_name'] ?? 'Member'));
$firstName = explode(' ', $fullName)[0] ?: 'Member';
$initial = strtoupper(mb_substr($fullName ?: 'M', 0, 1));
$pendingCount = $pendingCount ?? 0;
$notificationCount = $notificationCount ?? $pendingCount;
?>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-top">
            <a class="brand" href="<?= e(url($homeHref)) ?>" aria-label="FltTrack home">
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><rect x="1.5" y="9" width="3" height="6" rx="1"/><rect x="4.5" y="6.5" width="3" height="11" rx="1"/><rect x="7.5" y="10.4" width="9" height="3.2" rx="1"/><rect x="16.5" y="6.5" width="3" height="11" rx="1"/><rect x="19.5" y="9" width="3" height="6" rx="1"/></svg></span>
                <span class="brand-name">Flt<span>Track</span><small>Gym Membership System</small></span>
            </a>
        </div>
        <nav class="side-nav">
            <?php foreach ($navItems as [$key, $label, $icon, $href]): ?>
                <a class="side-link <?= $activeNav === $key ? 'active' : '' ?> <?= $key === 'logout' ? 'logout-link' : '' ?>" href="<?= e(url($href)) ?>">
                    <i class="bi <?= e($icon) ?>"></i><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if (!$isAdmin): ?>
            <div class="sidebar-art" aria-hidden="true">
                <div class="sidebar-art-copy">STRONGER<br>THAN YESTERDAY</div>
            </div>
        <?php endif; ?>
    </aside>
    <div class="app-main">
        <header class="topbar dash-topbar">
            <div class="dash-search">
                <i class="bi bi-search"></i>
                <input type="search" id="dashboard-search" data-dashboard-search placeholder="Search..." aria-label="Search dashboard" autocomplete="off">
            </div>
            <div class="topbar-right">
                <a class="topbar-icon" href="<?= e(url($notifyHref)) ?>" aria-label="Notifications" title="Notifications">
                    <i class="bi bi-bell"></i>
                    <?php if ($notificationCount > 0): ?><span class="notif-badge"><?= (int) $notificationCount ?></span><?php endif; ?>
                </a>
                <span class="topbar-divider"></span>
                <a class="topbar-profile" href="<?= e(url($profileHref)) ?>">
                    <span class="user-avatar topbar-avatar"><?= e($initial) ?></span>
                    <span class="topbar-name"><?= e($firstName) ?></span>
                    <i class="bi bi-chevron-down"></i>
                </a>
            </div>
        </header>
        <main class="content">
