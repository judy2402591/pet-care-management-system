<?php
declare(strict_types=1);

namespace PetCare\Models;

final class User
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        private readonly ?string $passwordHash = null
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['id'], $row['name'], $row['email'], $row['role'], $row['password_hash'] ?? null);
    }

    public static function fromSession(array $data): self
    {
        return new self((int) $data['id'], (string) $data['name'], (string) $data['email'], (string) $data['role']);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function verifyPassword(string $password): bool
    {
        return $this->passwordHash !== null && password_verify($password, $this->passwordHash);
    }

    /** Public representation: never contains the password hash. */
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'email' => $this->email, 'role' => $this->role];
    }
}
