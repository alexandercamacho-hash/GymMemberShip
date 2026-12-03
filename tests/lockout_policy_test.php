<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

define('LOCKOUT_T1', 15);
define('LOCKOUT_T2', 30);
define('LOCKOUT_T3', 60);

require_once dirname(__DIR__) . '/php/auth.php';

test_same('3 failures maps to 15 seconds', 15, lockout_seconds_for_failures(3));
test_same('6 failures maps to 30 seconds', 30, lockout_seconds_for_failures(6));
test_same('9 failures maps to 60 seconds', 60, lockout_seconds_for_failures(9));

foreach ([0, 1, 2, 4, 5, 7, 8, 10, 12] as $count) {
    test_check('failure count ' . $count . ' is not a lockout tier', lockout_seconds_for_failures($count) === null);
}

exit(test_summary());
