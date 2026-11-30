<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('member');

$stmt = db()->prepare('SELECT id, member_code FROM members WHERE user_id = :uid LIMIT 1');
$stmt->execute(['uid' => current_user()['id']]);
$member = $stmt->fetch();

if (!$member) {
    set_flash('warning', 'No member record is linked to your account.');
    redirect('member/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(post('csrf_token'))) {
        reject_csrf();
    }
    if (post('action') === 'check_in') {
        $stmt = db()->prepare('INSERT INTO attendance (member_id, check_in, calories_burned, notes) VALUES (:id, NOW(), 0, :notes)');
        $stmt->execute(['id' => $member['id'], 'notes' => post('notes', 'Workout') ?: 'Workout']);
        log_event('WORKOUT_CHECK_IN', current_user()['username'], (int) current_user()['id'], $member['member_code']);
        set_flash('success', 'Workout started. Good luck!');
    } elseif (post('action') === 'check_out') {
        $stmt = db()->prepare('UPDATE attendance SET check_out = NOW(), calories_burned = :calories WHERE id = :id AND member_id = :mid AND check_out IS NULL');
        $stmt->execute(['calories' => max(0, (int) post('calories')), 'id' => (int) post('attendance_id'), 'mid' => $member['id']]);
        log_event('WORKOUT_CHECK_OUT', current_user()['username'], (int) current_user()['id'], $member['member_code']);
        set_flash('success', 'Workout saved. Nice job!');
    }
    redirect('member/attendance.php');
}

$stmt = db()->prepare('SELECT * FROM attendance WHERE member_id = :id AND check_out IS NULL ORDER BY check_in DESC LIMIT 1');
$stmt->execute(['id' => $member['id']]);
$active = $stmt->fetch();

$stmt = db()->prepare('SELECT * FROM attendance WHERE member_id = :id ORDER BY check_in DESC LIMIT 20');
$stmt->execute(['id' => $member['id']]);
$history = $stmt->fetchAll();

$stmt = db()->prepare('SELECT COUNT(*) AS workouts, COALESCE(SUM(calories_burned),0) AS calories FROM attendance WHERE member_id = :id');
$stmt->execute(['id' => $member['id']]);
$totals = $stmt->fetch();

$pageTitle = 'Workouts';
$headerMode = 'user';
$activeNav = 'workouts';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<section class="hero">
    <div class="hero-kicker">TRAIN HARDER, LIVE STRONGER.</div>
    <h1 class="hero-tagline">Every session counts.</h1>
    <p class="hero-subtitle">Check in when you start, check out when you finish, then log the calories you burned.</p>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card stat-card"><div class="stat-icon blue"><i class="bi bi-lightning-charge-fill"></i></div><div><div class="stat-value"><?= e($totals['workouts']) ?></div><div class="stat-label">Total workouts</div></div></div></div>
    <div class="col-md-6"><div class="card stat-card"><div class="stat-icon orange"><i class="bi bi-fire"></i></div><div><div class="stat-value"><?= e(number_format((int) $totals['calories'])) ?></div><div class="stat-label">Total calories</div></div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-stopwatch"></i> Current session</div>
    <div class="card-body">
        <?php if ($active): ?>
            <?php $minutes = max(0, round((time() - strtotime($active['check_in'])) / 60)); ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div><span class="badge badge-soft">Checked in <?= e(date_display($active['check_in'], 'M d, Y h:i A')) ?></span>
                    <div class="stat-value mt-2"><?= e($minutes) ?> <span class="fs-6 text-secondary">minutes so far</span></div></div>
                <form method="post" class="d-flex flex-wrap align-items-end gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="check_out">
                    <input type="hidden" name="attendance_id" value="<?= e($active['id']) ?>">
                    <div><label class="form-label small mb-1" for="calories">Calories burned</label><input class="form-control" id="calories" name="calories" type="number" min="0" value="0" required></div>
                    <button class="btn btn-success" type="submit"><i class="bi bi-check2-circle"></i> Finish workout</button>
                </form>
            </div>
        <?php else: ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="text-secondary">You are not checked in right now.</div>
                <form method="post" class="d-flex flex-wrap align-items-end gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="check_in">
                    <div><label class="form-label small mb-1" for="notes">Session note</label><input class="form-control" id="notes" name="notes" type="text" placeholder="e.g. Chest day" value="Workout"></div>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-lightning-charge"></i> Start Workout</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-list-ul"></i> Workout history</div>
    <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Date</th><th>Check in</th><th>Check out</th><th>Duration</th><th>Calories</th><th>Note</th></tr></thead>
        <tbody>
        <?php if (!$history): ?><tr><td colspan="6" class="text-center text-secondary py-4">No workouts logged yet.</td></tr><?php else: foreach ($history as $row): ?>
            <tr><td><?= e(date_display($row['check_in'])) ?></td><td><?= e(date_display($row['check_in'], 'h:i A')) ?></td>
            <td><?= $row['check_out'] ? e(date_display($row['check_out'], 'h:i A')) : '<span class="badge badge-soft">Active</span>' ?></td>
            <td><?= $row['check_out'] ? e(max(0, round((strtotime($row['check_out']) - strtotime($row['check_in'])) / 60))) . ' min' : '—' ?></td>
            <td><?= e($row['calories_burned'] ?: '—') ?></td><td class="text-secondary"><?= e($row['notes'] ?: '—') ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table></div></div>
</div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
