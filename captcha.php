<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/php/captcha.php';

if (empty($_SESSION['captcha_answer']) || isset($_GET['refresh'])) {
    captcha_refresh();
}
captcha_image($_SESSION['captcha_answer']);
