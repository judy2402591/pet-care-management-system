<?php
declare(strict_types=1);

/**
 * Application bootstrap: configuration (and session) + class autoloading.
 * Every web entry point and the cron job include this file first.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/autoload.php';
