<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
log_event('ADMIN_VIEWED_DASHBOARD', current_user()['username'], (int) current_user()['id'], 'Monitoring dashboard opened');

$summary = today_summary();
$chart = failed_per_hour();
$ips = top_ips();
$flags = latest_flags();

$filters = [
    'from'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? (string) $_GET['from'] : '',
    'to'       => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? (string) $_GET['to'] : '',
    'event'    => substr((string) ($_GET['event'] ?? ''), 0, 40),
    'username' => substr((string) ($_GET['username'] ?? ''), 0, 100),
    'ip'       => substr((string) ($_GET['ip'] ?? ''), 0, 45),
];
$events = recent_events($filters);
$types = event_types();

$pageTitle = 'Security Monitoring';
$headerMode = 'user';
$activeNav = 'monitor';
$pageScripts = ['js/chart.min.js', 'js/monitor.js'];
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<section class="hero">
    <div class="hero-kicker">READ-ONLY · ADMIN ONLY</div>
    <h1 class="hero-tagline">Security monitoring</h1>
    <p class="hero-subtitle">Live view of the append-only activity log. Every dashboard open is logged for accountability.</p>
</section>

<div class="stat-grid mb-4">
    <div class="dashboard-card"><h2>Successful log-ins</h2><div class="stat-value" data-summary="login_success"><?= e($summary['login_success']) ?></div></div>
    <div class="dashboard-card"><h2>Failed log-ins</h2><div class="stat-value" data-summary="login_failed"><?= e($summary['login_failed']) ?></div></div>
    <div class="dashboard-card"><h2>Accounts locked</h2><div class="stat-value" data-summary="locked"><?= e($summary['locked']) ?></div></div>
    <div class="dashboard-card"><h2>IPs blocked</h2><div class="stat-value" data-summary="ips_blocked"><?= e($summary['ips_blocked']) ?></div></div>
    <div class="dashboard-card"><h2>OTPs sent</h2><div class="stat-value" data-summary="otp_sent"><?= e($summary['otp_sent']) ?></div></div>
    <div class="dashboard-card"><h2>OTPs failed</h2><div class="stat-value" data-summary="otp_failed"><?= e($summary['otp_failed']) ?></div></div>
    <div class="dashboard-card"><h2>Alert emails sent</h2><div class="stat-value" data-summary="alerts"><?= e($summary['alerts']) ?></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card"><div class="card-header"><i class="bi bi-bar-chart-line"></i> Failed log-ins per hour (last 24 hours)</div>
            <div class="card-body"><canvas id="failChart" height="110"></canvas></div></div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100"><div class="card-header"><i class="bi bi-globe2"></i> Top IP addresses (24 hours)</div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0 log-table">
                <thead><tr><th>IP</th><th>Failures</th><th>Users</th><th>Blocked</th></tr></thead>
                <tbody id="ipRows">
                <?php if (!$ips): ?><tr><td colspan="4" class="text-center text-secondary">No failed log-ins.</td></tr><?php else: foreach ($ips as $row): ?>
                    <tr><td><?= e($row['ip_address']) ?></td><td><?= e($row['failures']) ?></td><td><?= e($row['usernames']) ?></td>
                    <td><?= $row['blocked'] ? '<span class="badge bg-danger">Yes</span>' : '<span class="badge bg-secondary">No</span>' ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table></div></div>
        </div>
    </div>
    <div class="col-12">
        <div class="card"><div class="card-header"><i class="bi bi-flag"></i> Flags from monitoring script</div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0 log-table">
                <thead><tr><th>Severity</th><th>Pattern</th><th>Target</th><th>Details</th><th>Date</th></tr></thead>
                <tbody id="flagRows">
                <?php if (!$flags): ?><tr><td colspan="5" class="text-center text-secondary">No flags today. Run <code>php scripts/monitor.php</code>.</td></tr><?php else: foreach ($flags as $row): ?>
                    <tr><td><span class="badge bg-<?= $row['severity'] === 'HIGH' ? 'danger' : ($row['severity'] === 'MED' ? 'warning' : 'secondary') ?>"><?= e($row['severity']) ?></span></td>
                    <td><?= e($row['pattern']) ?></td><td><?= e($row['target']) ?></td><td><?= e($row['details'] ?: '—') ?></td><td><?= e($row['flag_date']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table></div></div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-list-ul"></i> Recent events (latest 50)</span><span class="small text-secondary" id="refreshNote">Auto-refresh: 60 seconds</span></div>
            <div class="card-body">
                <form method="get" action="<?= e(url('admin/monitor.php')) ?>" class="row g-2 align-items-end">
                    <div class="col-md-2"><label class="form-label small" for="from">From</label><input class="form-control" id="from" name="from" type="date" value="<?= e($filters['from']) ?>"></div>
                    <div class="col-md-2"><label class="form-label small" for="to">To</label><input class="form-control" id="to" name="to" type="date" value="<?= e($filters['to']) ?>"></div>
                    <div class="col-md-2"><label class="form-label small" for="event">Event type</label>
                        <select class="form-select" id="event" name="event"><option value="">All</option>
                            <?php foreach ($types as $type): ?><option value="<?= e($type) ?>" <?= $filters['event'] === $type ? 'selected' : '' ?>><?= e($type) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><label class="form-label small" for="username">Username</label><input class="form-control" id="username" name="username" value="<?= e($filters['username']) ?>"></div>
                    <div class="col-md-2"><label class="form-label small" for="ip">IP address</label><input class="form-control" id="ip" name="ip" value="<?= e($filters['ip']) ?>"></div>
                    <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Apply filters</button></div>
                </form>
            </div>
            <div class="card-body p-0"><div class="table-responsive"><table class="table mb-0 log-table">
                <thead><tr><th>Time (PHT)</th><th>Event</th><th>Username typed</th><th>User</th><th>IP</th><th>Browser</th><th>Details</th></tr></thead>
                <tbody id="eventRows">
                <?php if (!$events): ?><tr><td colspan="7" class="text-center text-secondary">No events match the filters.</td></tr><?php else: foreach ($events as $row): ?>
                    <tr><td><?= e(date_display($row['created_at'], 'M d, Y h:i A')) ?></td><td><?= e($row['event_type']) ?></td>
                    <td><?= e($row['username_typed'] ?: '—') ?></td><td><?= e($row['user_id'] ?? '—') ?></td>
                    <td><?= e($row['ip_address'] ?: '—') ?></td><td><?= e($row['user_agent'] ?: '—') ?></td><td><?= e($row['details'] ?: '—') ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table></div></div>
        </div>
    </div>
</div>

<script id="monitorSeed" type="application/json"><?= json_encode(['chart' => $chart], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
