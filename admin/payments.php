<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
$pageTitle = 'Payments';
$headerMode = 'user';
$activeNav = 'payments';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card"><div class="card-header">Payments</div><div class="card-body text-secondary">Payment records are shown on the admin overview.</div></div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
