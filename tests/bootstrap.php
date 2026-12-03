<?php
declare(strict_types=1);

/* Shared, database-free bootstrap for the PHP test suites. */
error_reporting(E_ALL);
date_default_timezone_set('Asia/Manila');

define('MIN_USERNAME_LEN', 6);
define('MAX_USERNAME_LEN', 20);
define('MIN_PASSWORD_LEN', 8);
define('MAX_NAME_LEN', 50);

require_once dirname(__DIR__) . '/php/validation.php';

$GLOBALS['test_pass'] = 0;
$GLOBALS['test_fail'] = 0;

function test_check(string $name, bool $ok, string $detail = ''): void
{
    if ($ok) {
        $GLOBALS['test_pass']++;
        echo "PASS  $name\n";
        return;
    }
    $GLOBALS['test_fail']++;
    echo "FAIL  $name";
    if ($detail !== '') {
        echo '  -- ' . $detail;
    }
    echo "\n";
}

function test_same(string $name, mixed $expected, mixed $actual): void
{
    test_check($name, $expected === $actual, 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
}

function test_summary(): int
{
    $pass = (int) $GLOBALS['test_pass'];
    $fail = (int) $GLOBALS['test_fail'];
    echo "\n$pass passed, $fail failed\n";
    return $fail === 0 ? 0 : 1;
}

function test_error(string $name, ?string $actual, string $expected): void
{
    test_same($name, $expected, $actual);
}
