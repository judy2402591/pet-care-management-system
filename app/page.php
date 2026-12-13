<?php
declare(strict_types=1);

/**
 * Shared page entry point. Each public page file (home.php, pets.php, ...)
 * is a two-line stub that calls show_page('<name>').
 */
require_once __DIR__ . '/bootstrap.php';

use PetCare\Controllers\PageController;
use PetCare\Core\Database;
use PetCare\Core\Session;
use PetCare\Repositories\MenuRepository;
use PetCare\Services\MenuService;

function show_page(string $page): void
{
    $session = new Session($_SESSION);
    try {
        $menuService = new MenuService(new MenuRepository(Database::getInstance()->connection()));
    } catch (Throwable $e) {
        error_log('PetCare database error: ' . $e->getMessage());
        http_response_code(500);
        echo 'PetCare could not connect to the database. Check config.php and run install.php.';
        return;
    }
    (new PageController($menuService))->show($page, $session->user());
}
