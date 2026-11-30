<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
$pageTitle = 'Plans';
$headerMode = 'user';
$activeNav = 'plans';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card"><div class="card-header">Plans</div><div class="card-body text-secondary">Membership plan management module.</div></div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
