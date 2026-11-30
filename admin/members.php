<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_login();
require_role('admin');
$pageTitle = 'Members';
$headerMode = 'user';
$activeNav = 'members';
include __DIR__ . '/../php/layout_head.php';
include __DIR__ . '/../php/sidebar.php';
?>
<div class="card"><div class="card-header">Members</div><div class="card-body text-secondary">Member management module. Registration is handled by members themselves through the secure form.</div></div>
<?php include __DIR__ . '/../php/app_footer.php'; ?>
