<?php
declare(strict_types=1);

namespace PetCare\Core;

use PetCare\Models\User;

/**
 * Thin wrapper around the PHP session. It works on an array reference so that
 * unit tests can use a plain array instead of the real $_SESSION.
 */
final class Session
{
    /** @param array<string,mixed> $store */
    public function __construct(private array &$store)
    {
    }

    public function user(): ?User
    {
        $data = $this->store['user'] ?? null;
        return is_array($data) ? User::fromSession($data) : null;
    }

    public function login(User $user): string
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $this->store['user'] = $user->toArray();
        $this->store['csrf'] = bin2hex(random_bytes(32));
        return $this->store['csrf'];
    }

    public function logout(): void
    {
        $this->store = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
            session_destroy();
        }
    }

    public function csrfToken(): string
    {
        if (empty($this->store['csrf'])) {
            $this->store['csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $this->store['csrf'];
    }

    public function isValidCsrf(string $token): bool
    {
        return $token !== '' && hash_equals((string) ($this->store['csrf'] ?? ''), $token);
    }
}
