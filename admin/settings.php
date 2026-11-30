<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
$pageTitle = 'Settings';
$headerMode = 'user';
$activeNav = 'settings';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card"><div class="card-header">Settings</div><div class="card-body text-secondary">Application settings are stored in the secure config file outside the web root.</div></div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
