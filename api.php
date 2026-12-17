<?php
/**
 * api.php
 * Purpose: api component in the Pet Care Management System.
 * Comments describe the main classes, methods, and important processing sections.
 */
declare(strict_types=1);

/**
 * JSON API entry point (front controller). All logic lives in app/.
 */
require_once __DIR__ . '/app/bootstrap.php';

use PetCare\Core\ControllerFactory;
use PetCare\Core\Database;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Core\Router;
use PetCare\Core\Session;

$session = new Session($_SESSION);
$router = (require __DIR__ . '/app/routes.php')(new Router());
$request = Request::fromGlobals();

try {
    $factory = new ControllerFactory(Database::getInstance()->connection(), $session);
    $response = $router->dispatch($request, $session, static fn (string $class) => $factory->make($class));
} catch (Throwable $e) {
    error_log('PetCare startup error: ' . $e->getMessage());
    $response = Response::error('PetCare could not connect to the database. Check config.php and run install.php.', 500);
}

$response->send();
