<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');

$stats = [
    'members'    => (int) db()->query('SELECT COUNT(*) FROM members')->fetchColumn(),
    'active'     => (int) db()->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND end_date >= CURDATE()")->fetchColumn(),
    'checked_in' => (int) db()->query('SELECT COUNT(*) FROM attendance WHERE DATE(check_in) = CURDATE()')->fetchColumn(),
    'revenue'    => (float) db()->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid' AND YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())")->fetchColumn(),
];

$recentPayments = db()->query(
    'SELECT p.id, p.amount, p.payment_date, p.method, p.status, u.full_name, m.member_code
     FROM payments p
     JOIN members m ON m.id = p.member_id
     JOIN users u ON u.id = m.user_id
     ORDER BY p.payment_date DESC, p.id DESC LIMIT 5'
)->fetchAll();

$expiringSoon = db()->query(
    "SELECT s.end_date, u.full_name, m.member_code, pl.name AS plan_name
     FROM subscriptions s
     JOIN members m ON m.id = s.member_id
     JOIN users u ON u.id = m.user_id
     JOIN membership_plans pl ON pl.id = s.plan_id
     WHERE s.status = 'active' AND s.end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
     ORDER BY s.end_date LIMIT 5"
)->fetchAll();

$newestMembers = db()->query(
    'SELECT m.member_code, u.full_name, m.join_date
     FROM members m JOIN users u ON u.id = m.user_id
     ORDER BY m.id DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Dashboard';
$headerMode = 'user';
$activeNav = 'dashboard';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 mb-1 fw-bold">Overview</h1>
        <div class="text-secondary">Welcome back, <?= e($user['full_name']) ?>. Here is what is happening today.</div>
    </div>
    <div class="text-end"><div class="text-secondary small"><i class="bi bi-calendar3"></i> <?= date('l, F d, Y') ?></div>
        <a class="btn btn-primary btn-sm mt-2" href="<?= e(url('admin/monitor.php')) ?>"><i class="bi bi-shield-lock"></i> Security Monitoring</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card">
            <div class="stat-icon blue"><i class="bi bi-people-fill"></i></div>
            <div><div class="stat-value"><?= e($stats['members']) ?></div><div class="stat-label">Total members</div></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card">
            <div class="stat-icon green"><i class="bi bi-card-checklist"></i></div>
            <div><div class="stat-value"><?= e($stats['active']) ?></div><div class="stat-label">Active subscriptions</div></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card">
            <div class="stat-icon amber"><i class="bi bi-calendar-check-fill"></i></div>
            <div><div class="stat-value"><?= e($stats['checked_in']) ?></div><div class="stat-label">Checked in today</div></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card">
            <div class="stat-icon violet"><i class="bi bi-cash-coin"></i></div>
            <div><div class="stat-value"><?= e(money($stats['revenue'])) ?></div><div class="stat-label">Revenue this month</div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history"></i> Recent payments</span>
                <span class="badge badge-soft">Latest 5</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Member</th><th>Date</th><th>Method</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        <?php if (!$recentPayments): ?>
                            <tr><td colspan="5" class="text-center text-secondary py-4">No payments recorded yet.</td></tr>
                        <?php else: foreach ($recentPayments as $row): ?>
                            <tr>
                                <td><strong><?= e($row['full_name']) ?></strong><div class="small text-secondary"><?= e($row['member_code']) ?></div></td>
                                <td><?= e(date_display($row['payment_date'])) ?></td>
                                <td class="text-capitalize"><?= e($row['method']) ?></td>
                                <td><span class="badge bg-<?= $row['status'] === 'paid' ? 'success' : ($row['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                                <td class="text-end fw-semibold"><?= e(money($row['amount'])) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-exclamation-triangle"></i> Expiring in 7 days</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php if (!$expiringSoon): ?>
                        <li class="list-group-item text-center text-secondary py-4">No memberships expiring soon.</li>
                    <?php else: foreach ($expiringSoon as $row): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong><?= e($row['full_name']) ?></strong>
                                <div class="small text-secondary"><?= e($row['plan_name']) ?> · <?= e($row['member_code']) ?></div>
                            </div>
                            <span class="badge bg-warning text-dark"><?= e(date_display($row['end_date'])) ?></span>
                        </li>
                    <?php endforeach; endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus"></i> Newest members</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Member</th><th>Member ID</th><th>Joined</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (!$newestMembers): ?>
                            <tr><td colspan="4" class="text-center text-secondary py-4">No members yet.</td></tr>
                        <?php else: foreach ($newestMembers as $row): ?>
                            <tr>
                                <td><?= e($row['full_name']) ?></td>
                                <td><?= e($row['member_code']) ?></td>
                                <td><?= e(date_display($row['join_date'])) ?></td>
                                <td><span class="badge bg-success">Active</span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../php/app_footer.php'; ?>
