<?php
declare(strict_types=1);

// Constants normally defined by config.php (no real database is contacted by the tests).
foreach (['DB_HOST' => 'localhost', 'DB_NAME' => 'petcare_test', 'DB_USER' => 'test', 'DB_PASS' => '', 'APP_TIMEZONE' => 'Africa/Cairo'] as $name => $value) {
    defined($name) || define($name, $value);
}
date_default_timezone_set(APP_TIMEZONE);

require_once __DIR__ . '/../app/autoload.php';
require_once __DIR__ . '/support/TestCase.php';
require_once __DIR__ . '/support/Database.php';
