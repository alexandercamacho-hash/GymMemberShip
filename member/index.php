<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('member');

$user = current_user();
$firstName = explode(' ', trim((string) $user['full_name']))[0] ?: 'Member';
$fitnessGoal = trim((string) ($user['fitness_goals'] ?? '')) ?: 'Stay consistent';
$goalProgress = 0;
$pendingCount = 0;
$workoutDelta = 0;
$monthWorkouts = 0;
$lastMonthWorkouts = 0;
$monthCalories = 0;
$lastMonthCalories = 0;
$caloriePct = null;

$stmt = db()->prepare('SELECT m.*, u.full_name FROM members m JOIN users u ON u.id = m.user_id WHERE m.user_id = :uid LIMIT 1');
$stmt->execute(['uid' => current_user()['id']]);
$member = $stmt->fetch();

$subscription = null;
$daysLeft = 0;
$progress = 0;
$workouts = 0;
$calories = 0;
$recent = [];
$payments = [];

if ($member) {
    $stmt = db()->prepare(
        "SELECT s.*, pl.name AS plan_name, pl.price FROM subscriptions s
         JOIN membership_plans pl ON pl.id = s.plan_id
         WHERE s.member_id = :id AND s.status = 'active' AND s.end_date >= CURDATE()
         ORDER BY s.end_date DESC LIMIT 1"
    );
    $stmt->execute(['id' => $member['id']]);
    $subscription = $stmt->fetch();

    if ($subscription) {
        $daysLeft = max(0, (int) ((strtotime($subscription['end_date']) - strtotime(date('Y-m-d'))) / 86400));
        $total = max(1, (int) ((strtotime($subscription['end_date']) - strtotime($subscription['start_date'])) / 86400));
        $progress = (int) max(0, min(100, round(($total - $daysLeft) / $total * 100)));
    }

    $stmt = db()->prepare('SELECT COUNT(*) AS workouts, COALESCE(SUM(calories_burned),0) AS calories FROM attendance WHERE member_id = :id');
    $stmt->execute(['id' => $member['id']]);
    $totals = $stmt->fetch();
    $workouts = (int) $totals['workouts'];
    $calories = (int) $totals['calories'];
    $goalProgress = min(100, (int) round($workouts / 20 * 100));

    $stmt = db()->prepare(
        "SELECT COUNT(*) AS workouts, COALESCE(SUM(calories_burned),0) AS calories
         FROM attendance
         WHERE member_id = :id AND check_in >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
    );
    $stmt->execute(['id' => $member['id']]);
    $month = $stmt->fetch();
    $monthWorkouts = (int) $month['workouts'];
    $monthCalories = (int) $month['calories'];

    $stmt = db()->prepare(
        "SELECT COUNT(*) AS workouts, COALESCE(SUM(calories_burned),0) AS calories
         FROM attendance
         WHERE member_id = :id
           AND check_in >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01')
           AND check_in < DATE_FORMAT(CURDATE(), '%Y-%m-01')"
    );
    $stmt->execute(['id' => $member['id']]);
    $lastMonth = $stmt->fetch();
    $lastMonthWorkouts = (int) $lastMonth['workouts'];
    $lastMonthCalories = (int) $lastMonth['calories'];
    $workoutDelta = $monthWorkouts - $lastMonthWorkouts;
    if ($lastMonthCalories > 0) {
        $caloriePct = (int) round((($monthCalories - $lastMonthCalories) / $lastMonthCalories) * 100);
    }

    $stmt = db()->prepare('SELECT check_in, check_out, calories_burned, notes FROM attendance WHERE member_id = :id ORDER BY check_in DESC LIMIT 5');
    $stmt->execute(['id' => $member['id']]);
    $recent = $stmt->fetchAll();

    $stmt = db()->prepare('SELECT amount, payment_date, method, status FROM payments WHERE member_id = :id ORDER BY payment_date DESC, id DESC LIMIT 5');
    $stmt->execute(['id' => $member['id']]);
    $payments = $stmt->fetchAll();
    $pendingCount = count(array_filter($payments, static fn(array $p): bool => ($p['status'] ?? '') === 'pending'));

    $notificationCount = $pendingCount;
    if ($subscription && $daysLeft <= 14) {
        $notificationCount++;
    }
    if ($recent && empty($recent[0]['check_out'])) {
        $notificationCount++;
    }
}

$pageTitle = 'Home';
$headerMode = 'user';
$activeNav = 'dashboard';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<section class="dashboard-page">
    <section class="dash-hero">
        <div class="dash-hero-copy">
            <h1>Welcome back, <span><?= e($firstName) ?>!</span></h1>
            <p>Your fitness journey continues. Stay consistent, reach your goals!</p>
            <div class="dash-actions">
                <a class="btn btn-primary dash-btn" href="<?= e(url('member/membership.php')) ?>"><i class="bi bi-bar-chart-line-fill"></i> View Progress</a>
                <a class="btn btn-outline-light dash-btn" href="<?= e(url('member/attendance.php')) ?>"><i class="bi bi-play-fill"></i> Start Workout</a>
            </div>
        </div>
        <div class="dash-quote" aria-hidden="true"><span>NO EXCUSES.</span><strong>JUST RESULTS.</strong></div>
    </section>

    <div class="dash-stats">
        <article class="dash-stat">
            <div class="dash-stat-icon blue"><i class="bi bi-dumbbell"></i></div>
            <div class="dash-stat-body">
                <div class="dash-stat-label">Total Workouts</div>
                <div class="dash-stat-value"><?= e($workouts) ?></div>
                <div class="dash-stat-trend"><i class="bi bi-arrow-up"></i> <?= $workoutDelta > 0 ? '+' . (int) $workoutDelta . ' this month' : (int) $monthWorkouts . ' this month' ?></div>
            </div>
        </article>
        <article class="dash-stat">
            <div class="dash-stat-icon blue"><i class="bi bi-calendar2-check"></i></div>
            <div class="dash-stat-body">
                <div class="dash-stat-label">Active Membership</div>
                <div class="dash-stat-value plan"><?= e($subscription['plan_name'] ?? 'No plan') ?></div>
                <?php if ($subscription): ?>
                    <span class="dash-pill active"><i class="bi bi-check2"></i> Active</span>
                <?php else: ?>
                    <span class="dash-pill inactive">Inactive</span>
                <?php endif; ?>
            </div>
        </article>
        <article class="dash-stat">
            <div class="dash-stat-icon orange"><i class="bi bi-fire"></i></div>
            <div class="dash-stat-body">
                <div class="dash-stat-label">Calories Burned</div>
                <div class="dash-stat-value"><?= e(number_format($calories)) ?></div>
                <div class="dash-stat-trend"><i class="bi bi-arrow-up"></i> <?= $caloriePct !== null ? ($caloriePct >= 0 ? '+' : '') . (int) $caloriePct . '% this month' : e(number_format($monthCalories)) . ' this month' ?></div>
            </div>
        </article>
        <article class="dash-stat">
            <div class="dash-stat-icon gold"><i class="bi bi-trophy"></i></div>
            <div class="dash-stat-body">
                <div class="dash-stat-label">Your Goal</div>
                <div class="dash-stat-value goal" title="<?= e($fitnessGoal) ?>"><?= e($fitnessGoal) ?></div>
                <div class="dash-goal-progress">
                    <div class="dash-goal-bar"><span style="width: <?= (int) $goalProgress ?>%"></span></div>
                    <em><?= (int) $goalProgress ?>%</em>
                </div>
            </div>
        </article>
    </div>

    <div class="dash-grid">
        <section class="dash-panel dash-workouts" id="recent-workouts">
            <header class="dash-panel-head">
                <h2><i class="bi bi-bar-chart-fill"></i> Recent Workouts</h2>
                <a href="<?= e(url('member/attendance.php')) ?>">View All <i class="bi bi-arrow-right"></i></a>
            </header>
            <div class="table-responsive">
                <table class="table dash-table mb-0">
                    <thead><tr><th>Date</th><th>Workout Type</th><th>Duration</th><th class="text-end">Calories</th></tr></thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="4" class="text-center text-secondary py-4">No workouts yet.</td></tr>
                    <?php else: foreach ($recent as $row):
                        $minutes = $row['check_out'] ? max(0, (int) round((strtotime($row['check_out']) - strtotime($row['check_in'])) / 60)) : null;
                        $type = trim((string) ($row['notes'] ?? '')) ?: 'Workout';
                    ?>
                        <tr data-search-row>
                            <td><i class="bi bi-calendar3"></i> <?= e(date_display($row['check_in'])) ?></td>
                            <td><?= e(ucfirst($type)) ?></td>
                            <td><?= $minutes !== null ? '<i class="bi bi-clock"></i> ' . e($minutes) . ' min' : '<span class="badge badge-soft">In progress</span>' ?></td>
                            <td class="text-end"><i class="bi bi-fire"></i> <?= $row['calories_burned'] ? e((int) $row['calories_burned']) . ' cal' : '—' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dash-panel dash-membership" id="membership">
            <header class="dash-panel-head">
                <h2><i class="bi bi-star-fill"></i> My Membership</h2>
                <a href="<?= e(url('member/membership.php')) ?>">Manage <i class="bi bi-arrow-right"></i></a>
            </header>
            <div class="dash-member-body">
                <?php if (!$subscription): ?>
                    <div class="dash-empty">
                        <i class="bi bi-exclamation-triangle"></i>
                        <p>No active membership. Please visit the front desk to renew.</p>
                        <a class="btn btn-primary btn-sm" href="<?= e(url('member/membership.php')) ?>">View plans</a>
                    </div>
                <?php else: ?>
                    <div class="dash-member-top">
                        <div class="dash-crown"><i class="bi bi-gem"></i></div>
                        <div class="dash-member-info">
                            <div class="dash-member-title"><?= e($subscription['plan_name']) ?> Membership <span class="dash-pill active"><i class="bi bi-check2"></i> Active</span></div>
                            <div class="dash-member-expiry">Expires on: <?= e(date_display($subscription['end_date'])) ?> · <?= e($daysLeft) ?> days left</div>
                        </div>
                    </div>
                    <div class="dash-member-features">
                        <span><i class="bi bi-check-circle-fill"></i> Access to all workouts</span>
                        <span><i class="bi bi-check-circle-fill"></i> Track progress</span>
                        <span><i class="bi bi-check-circle-fill"></i> Nutrition plans</span>
                    </div>
                    <div class="dash-member-meta">Member ID: <?= e($member['member_code']) ?> · Plan: <?= e(money($subscription['price'])) ?></div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="dash-panel dash-payments">
        <header class="dash-panel-head">
            <h2><i class="bi bi-cash-stack"></i> Recent Payments</h2>
            <a href="<?= e(url('member/payments.php')) ?>">View All <i class="bi bi-arrow-right"></i></a>
        </header>
        <div class="table-responsive">
            <table class="table dash-table mb-0">
                <thead><tr><th>Date</th><th>Method</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                <?php if (!$payments): ?>
                    <tr><td colspan="4" class="text-center text-secondary py-4">No payments yet.</td></tr>
                <?php else: foreach ($payments as $row): ?>
                    <tr data-search-row>
                        <td><?= e(date_display($row['payment_date'])) ?></td>
                        <td class="text-capitalize"><?= e($row['method']) ?></td>
                        <td><span class="badge bg-<?= $row['status'] === 'paid' ? 'success' : ($row['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                        <td class="text-end fw-semibold"><?= e(money($row['amount'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
<?php include __DIR__ . '/../php/app_footer.php'; ?>