<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PDO;
use PetCare\Core\Exceptions\ConflictException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Repositories\UserRepository;
use PetCare\Services\AuthService;

final class AuthServiceTest extends TestCase
{
    private AuthService $auth;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        $this->auth = new AuthService(new UserRepository($this->pdo));
    }

    public function testRegisterCreatesOwnerWithHashedPassword(): void
    {
        $user = $this->auth->register(['name' => 'Sara', 'email' => 'SARA@x.com', 'password' => 'password1']);
        $this->assertSame('sara@x.com', $user->email);
        $this->assertSame('user', $user->role);
        $hash = $this->pdo->query('SELECT password_hash FROM users')->fetchColumn();
        $this->assertTrue($hash !== 'password1' && password_verify('password1', $hash));
    }

    public function testRegisterAlwaysCreatesRoleUserEvenIfRoleIsSubmitted(): void
    {
        $user = $this->auth->register(['name' => 'Mallory', 'email' => 'm@x.com', 'password' => 'password1', 'role' => 'admin']);
        $this->assertSame('user', $user->role);
    }

    public function testRegisterRejectsDuplicateEmail(): void
    {
        $data = ['name' => 'Sara', 'email' => 'sara@x.com', 'password' => 'password1'];
        $this->auth->register($data);
        $this->assertThrows(ConflictException::class, fn () => $this->auth->register($data));
    }

    public function testRegisterValidatesInput(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->auth->register(['name' => 'S', 'email' => 'a@x.com', 'password' => 'password1']));
        $this->assertThrows(ValidationException::class, fn () => $this->auth->register(['name' => 'Sara', 'email' => 'bad', 'password' => 'password1']));
        $this->assertThrows(ValidationException::class, fn () => $this->auth->register(['name' => 'Sara', 'email' => 'a@x.com', 'password' => 'short']));
    }

    public function testAuthenticateSucceedsAndFails(): void
    {
        $this->auth->register(['name' => 'Sara', 'email' => 'sara@x.com', 'password' => 'password1']);
        $this->assertSame('sara@x.com', $this->auth->authenticate(['email' => 'sara@x.com', 'password' => 'password1'])->email);
        $this->assertThrows(ValidationException::class, fn () => $this->auth->authenticate(['email' => 'sara@x.com', 'password' => 'nope']));
        $this->assertThrows(ValidationException::class, fn () => $this->auth->authenticate(['email' => 'ghost@x.com', 'password' => 'password1']));
    }
}
