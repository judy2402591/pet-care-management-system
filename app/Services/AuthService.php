<?php
declare(strict_types=1);

namespace PetCare\Services;

use PetCare\Core\Exceptions\ConflictException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Core\Validator;
use PetCare\Models\User;
use PetCare\Repositories\UserRepository;

final class AuthService
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function register(array $data): User
    {
        $name = Validator::requiredString($data['name'] ?? '', 'Name', 120, 2);
        $email = Validator::email($data['email'] ?? '');
        $password = Validator::password($data['password'] ?? '');

        if ($this->users->findByEmail($email) !== null) {
            throw new ConflictException('This email is already registered.');
        }
        return $this->users->create($name, $email, $password);
    }

    public function authenticate(array $data): User
    {
        $email = Validator::email($data['email'] ?? '');
        $user = $this->users->findByEmail($email);
        if ($user === null || !$user->verifyPassword((string) ($data['password'] ?? ''))) {
            throw new ValidationException('The email or password is incorrect.');
        }
        return $user;
    }
}
