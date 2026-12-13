<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PDO;
use PDOStatement;

/**
 * Repository pattern: every repository owns the SQL for one aggregate so that
 * controllers and services never build queries themselves.
 */
abstract class Repository
{
    public function __construct(protected readonly PDO $pdo)
    {
    }

    /** @param array<int|string,mixed> $params */
    protected function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    protected function insertedId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }
}
