<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\User;

final class UserRepository extends Repository
{
    private const COLUMNS = 'id, name, email, password_hash, role';

    public function findByEmail(string $email): ?User
    {
        $row = $this->run('SELECT ' . self::COLUMNS . ' FROM users WHERE email = ?', [$email])->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function findById(int $id): ?User
    {
        $row = $this->run('SELECT ' . self::COLUMNS . ' FROM users WHERE id = ?', [$id])->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function create(string $name, string $email, string $password, string $role = User::ROLE_USER): User
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->run(
            'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
            [$name, $email, $hash, $role]
        );
        return new User($this->insertedId(), $name, $email, $role, $hash);
    }

    /** @return User[] */
    public function findOwners(): array
    {
        $rows = $this->run('SELECT ' . self::COLUMNS . ' FROM users WHERE role = ? ORDER BY name', [User::ROLE_USER])->fetchAll();
        return array_map([User::class, 'fromRow'], $rows);
    }

    public function firstAdminId(): ?int
    {
        $id = $this->run('SELECT id FROM users WHERE role = ? ORDER BY id LIMIT 1', [User::ROLE_ADMIN])->fetchColumn();
        return $id === false ? null : (int) $id;
    }
}
