<?php
declare(strict_types=1);

/**
 * Runs every tests/unit/*Test.php class.
 *   php tests/run.php
 * Exit code is 0 when all tests pass.
 */
require_once __DIR__ . '/bootstrap.php';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "The pdo_sqlite extension is required to run the tests (enable it in php.ini).\n");
    exit(2);
}

$passed = 0;
$failures = [];
foreach (glob(__DIR__ . '/unit/*Test.php') as $file) {
    require_once $file;
    $class = 'PetCare\\Tests\\' . basename($file, '.php');
    echo $class . "\n";
    [$ok, $failed] = (new $class())->run();
    $passed += $ok;
    array_push($failures, ...$failed);
}

echo "\nTests: $passed passed, " . count($failures) . " failed\n";
foreach ($failures as $failure) {
    echo " - $failure\n";
}
exit($failures ? 1 : 0);
