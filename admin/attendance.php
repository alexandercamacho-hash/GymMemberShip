<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
$pageTitle = 'Attendance';
$headerMode = 'user';
$activeNav = 'dashboard';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card"><div class="card-header">Attendance</div><div class="card-body text-secondary">Check-in activity is shown on the admin overview.</div></div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
