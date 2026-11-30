<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
$pageTitle = 'Reports';
$headerMode = 'user';
$activeNav = 'dashboard';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card"><div class="card-header">Reports</div><div class="card-body text-secondary">Security reports are available on the monitoring page.</div></div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
