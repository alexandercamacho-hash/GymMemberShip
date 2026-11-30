<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('member');

$user = current_user();

$stmt = db()->prepare('SELECT full_name, email, phone, medical_notes, fitness_goals, emergency_contact, membership_plan FROM users WHERE id = :id');
$stmt->execute(['id' => $user['id']]);
$profile = $stmt->fetch();
$medical = decrypt_value($profile['medical_notes']);

$pageTitle = 'Settings';
$headerMode = 'user';
$activeNav = 'settings';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card">
    <div class="card-header"><i class="bi bi-gear-fill"></i> My account</div>
    <div class="card-body"><div class="row g-3">
        <div class="col-md-6"><div class="stat-label">NAME</div><div class="fw-semibold"><?= e($profile['full_name']) ?></div></div>
        <div class="col-md-6"><div class="stat-label">EMAIL</div><div class="fw-semibold"><?= e($profile['email']) ?></div></div>
        <div class="col-md-6"><div class="stat-label">EMERGENCY CONTACT</div><div class="fw-semibold"><?= e($profile['emergency_contact']) ?></div></div>
        <div class="col-md-6"><div class="stat-label">PLAN</div><div class="fw-semibold"><?= e($profile['membership_plan']) ?></div></div>
        <div class="col-md-6"><div class="stat-label">FITNESS GOALS</div><div class="fw-semibold"><?= e($profile['fitness_goals'] ?: '—') ?></div></div>
        <div class="col-12"><div class="stat-label">MEDICAL NOTES</div><div class="fw-semibold"><?= e($medical !== '' ? $medical : '—') ?></div></div>
    </div></div>
</div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
