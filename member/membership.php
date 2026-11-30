<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('member');

$stmt = db()->prepare('SELECT m.*, u.full_name FROM members m JOIN users u ON u.id = m.user_id WHERE m.user_id = :uid LIMIT 1');
$stmt->execute(['uid' => current_user()['id']]);
$member = $stmt->fetch();

$subscriptions = [];
$current = null;
$daysLeft = 0;
$progress = 0;
$medical = '';

if ($member) {
    $stmt = db()->prepare(
        "SELECT s.*, pl.name AS plan_name, pl.price FROM subscriptions s
         JOIN membership_plans pl ON pl.id = s.plan_id WHERE s.member_id = :id ORDER BY s.id DESC"
    );
    $stmt->execute(['id' => $member['id']]);
    $subscriptions = $stmt->fetchAll();

    foreach ($subscriptions as $row) {
        if ($row['status'] === 'active' && strtotime($row['end_date']) >= strtotime(date('Y-m-d'))) {
            $current = $row;
            break;
        }
    }
    if ($current) {
        $daysLeft = max(0, (int) ((strtotime($current['end_date']) - strtotime(date('Y-m-d'))) / 86400));
        $total = max(1, (int) ((strtotime($current['end_date']) - strtotime($current['start_date'])) / 86400));
        $progress = (int) max(0, min(100, round(($total - $daysLeft) / $total * 100)));
    }

    // Decrypt only for the owner of the record.
    $stmt = db()->prepare('SELECT medical_notes FROM users WHERE id = :id');
    $stmt->execute(['id' => current_user()['id']]);
    $medical = decrypt_value($stmt->fetchColumn());
}

$pageTitle = 'Progress';
$headerMode = 'user';
$activeNav = 'progress';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<section class="hero">
    <div class="hero-kicker">TRAIN HARDER, LIVE STRONGER.</div>
    <h1 class="hero-tagline">Your progress, at a glance.</h1>
    <p class="hero-subtitle">See where you are in your current membership and how far you have come.</p>
</section>

<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100">
        <div class="card-header"><i class="bi bi-bullseye"></i> Goal progress</div>
        <div class="card-body text-center py-4">
            <?php if (!$current): ?><div class="alert alert-warning mb-0">No active membership right now.</div><?php else: ?>
                <div class="stat-value" style="font-size:3rem"><?= e($progress) ?>%</div>
                <div class="stat-label mb-4">of your current plan completed</div>
                <progress class="goal large mx-auto d-block" style="max-width:320px" max="100" value="<?= e($progress) ?>"></progress>
                <div class="d-flex justify-content-between text-secondary small mt-3 mx-auto" style="max-width:320px">
                    <span><?= e(date_display($current['start_date'])) ?></span><span><?= e(date_display($current['end_date'])) ?></span>
                </div>
                <div class="mt-4"><span class="badge badge-soft"><?= e($current['plan_name']) ?></span> <span class="badge bg-success">Active</span></div>
            <?php endif; ?>
        </div>
    </div></div>
    <div class="col-lg-7"><div class="card h-100">
        <div class="card-header"><i class="bi bi-card-checklist"></i> Membership details</div>
        <div class="card-body">
            <?php if (!$member): ?><div class="alert alert-warning mb-0">No member record linked to your account.</div><?php else: ?>
                <div class="row g-3">
                    <div class="col-sm-6"><div class="stat-label">MEMBER ID</div><div class="fw-semibold"><?= e($member['member_code']) ?></div></div>
                    <div class="col-sm-6"><div class="stat-label">NAME</div><div class="fw-semibold"><?= e($member['full_name']) ?></div></div>
                    <div class="col-sm-6"><div class="stat-label">JOINED</div><div class="fw-semibold"><?= e(date_display($member['join_date'])) ?></div></div>
                    <div class="col-sm-6"><div class="stat-label">DAYS LEFT</div><div class="fw-semibold"><?= e($daysLeft) ?> days</div></div>
                    <div class="col-sm-6"><div class="stat-label">PLAN</div><div class="fw-semibold"><?= e($current['plan_name'] ?? '—') ?></div></div>
                    <div class="col-sm-6"><div class="stat-label">PLAN PRICE</div><div class="fw-semibold"><?= e($current ? money($current['price']) : '—') ?></div></div>
                    <div class="col-12"><div class="stat-label">MEDICAL NOTES (decrypted for you)</div><div class="fw-semibold"><?= e($medical !== '' ? $medical : '—') ?></div></div>
                </div>
            <?php endif; ?>
        </div>
    </div></div>
    <div class="col-12"><div class="card">
        <div class="card-header"><i class="bi bi-clock-history"></i> Membership history</div>
        <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Plan</th><th>Start</th><th>End</th><th>Status</th><th class="text-end">Price</th></tr></thead>
            <tbody>
            <?php if (!$subscriptions): ?><tr><td colspan="5" class="text-center text-secondary py-4">No subscription history.</td></tr><?php else: foreach ($subscriptions as $row): ?>
                <tr><td><?= e($row['plan_name']) ?></td><td><?= e(date_display($row['start_date'])) ?></td><td><?= e(date_display($row['end_date'])) ?></td>
                <td><span class="badge bg-<?= $row['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                <td class="text-end"><?= e(money($row['price'])) ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div></div>
    </div></div>
</div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
