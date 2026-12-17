<?php
/**
 * install.php
 * Purpose: install component in the Pet Care Management System.
 * Comments describe the main classes, methods, and important processing sections.
 */
declare(strict_types=1);

/**
 * One-time installer: creates the database, tables, dynamic menu and the two
 * demo accounts. Delete this file after a successful installation.
 */
require_once __DIR__ . '/config.php';

/** Splits an SQL script into statements, ignoring "--" comment lines. @return string[] */
function sql_statements(string $script): array
{
    $lines = array_filter(explode("\n", $script), static fn (string $l): bool => !str_starts_with(trim($l), '--'));
    return array_values(array_filter(array_map('trim', explode(';', implode("\n", $lines)))));
}

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    foreach (sql_statements((string) file_get_contents(__DIR__ . '/database/schema.sql')) as $statement) {
        $pdo->exec($statement);
    }
    $pdo->exec('USE `' . DB_NAME . '`');

    $seed = $pdo->prepare('INSERT IGNORE INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $seed->execute(['PetCare Administrator', 'admin@petcare.com', password_hash('Admin123!', PASSWORD_DEFAULT), 'admin']);
    $seed->execute(['Pet Owner', 'user@petcare.com', password_hash('User123!', PASSWORD_DEFAULT), 'user']);
    // No sample pets, appointments or medical records are inserted.

    echo '<h1>PetCare database installed successfully</h1>'
        . '<p>Admin account: admin@petcare.com / Admin123!</p>'
        . '<p>Demo user: user@petcare.com / User123!</p>'
        . '<p><strong>Security:</strong> Delete or rename install.php after setup.</p>'
        . '<p><a href="login.php">Open PetCare</a></p>';
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Installation failed: ' . htmlspecialchars($e->getMessage());
}
