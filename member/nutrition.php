<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('member');

$pageTitle = 'Nutrition';
$headerMode = 'user';
$activeNav = 'nutrition';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<section class="hero">
    <div class="hero-kicker">TRAIN HARDER, LIVE STRONGER.</div>
    <h1 class="hero-tagline">Nutrition</h1>
    <p class="hero-subtitle">Meal planning will be added here. Your workouts and progress are already available.</p>
</section>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
