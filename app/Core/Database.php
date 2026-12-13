<?php
declare(strict_types=1);

namespace PetCare\Core;

use PDO;

/**
 * Singleton: exactly one Database object (and therefore one PDO connection)
 * exists per request. The connection is opened lazily on first use.
 */
final class Database
{
    private static ?self $instance = null;
    private ?PDO $pdo = null;

    private function __construct(private readonly array $config)
    {
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new \LogicException('The Database singleton cannot be unserialized.');
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self([
                'host' => DB_HOST,
                'name' => DB_NAME,
                'user' => DB_USER,
                'pass' => DB_PASS,
            ]);
        }
        return self::$instance;
    }

    public function connection(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                $this->config['host'],
                $this->config['name']
            );
            $this->pdo = new PDO($dsn, $this->config['user'], $this->config['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return $this->pdo;
    }
}
