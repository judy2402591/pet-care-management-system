<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PDO;
use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\NotFoundException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Models\User;
use PetCare\Repositories\PetRepository;
use PetCare\Repositories\UserRepository;
use PetCare\Services\PetService;

final class PetServiceTest extends TestCase
{
    private PetService $pets;
    private PDO $pdo;
    private User $admin;
    private User $owner;
    private User $other;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        [$this->admin, $this->owner] = TestDatabase::seedUsers($this->pdo);
        $this->other = (new UserRepository($this->pdo))->create('Other', 'other@petcare.test', 'Other123!');
        $this->pets = new PetService(new PetRepository($this->pdo));
    }

    private function data(array $override = []): array
    {
        return $override + ['name' => 'Bella', 'species' => 'Dog', 'breed' => 'Lab', 'age' => '2', 'notes' => ''];
    }

    public function testCreateAndList(): void
    {
        $pet = $this->pets->create($this->owner, $this->data());
        $this->assertSame('Bella', $pet->name);
        $this->assertCount(1, $this->pets->listFor($this->owner));
    }

    public function testOwnersOnlySeeTheirOwnPetsAdminSeesAll(): void
    {
        $this->pets->create($this->owner, $this->data());
        $this->pets->create($this->other, $this->data(['name' => 'Milo']));
        $this->assertCount(1, $this->pets->listFor($this->owner));
        $this->assertCount(2, $this->pets->listFor($this->admin));
    }

    public function testAdministratorCannotCreatePet(): void
    {
        $this->assertThrows(AuthorizationException::class, fn () => $this->pets->create($this->admin, $this->data()));
    }

    public function testCreateValidatesInput(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->pets->create($this->owner, $this->data(['name' => ''])));
        $this->assertThrows(ValidationException::class, fn () => $this->pets->create($this->owner, $this->data(['species' => 'Dragon'])));
        $this->assertThrows(ValidationException::class, fn () => $this->pets->create($this->owner, $this->data(['age' => str_repeat('1', 41)])));
    }

    public function testUpdateOwnPet(): void
    {
        $pet = $this->pets->create($this->owner, $this->data());
        $updated = $this->pets->update($this->owner, $pet->id, $this->data(['name' => 'Luna', 'species' => 'Cat']));
        $this->assertSame('Luna', $updated->name);
        $this->assertSame('Cat', $updated->species);
    }

    public function testCannotUpdateOrDeleteAnotherOwnersPet(): void
    {
        $pet = $this->pets->create($this->owner, $this->data());
        $this->assertThrows(NotFoundException::class, fn () => $this->pets->update($this->other, $pet->id, $this->data()));
        $this->assertThrows(NotFoundException::class, fn () => $this->pets->delete($this->other, $pet->id));
        $this->assertCount(1, $this->pets->listFor($this->owner));
    }

    public function testDeleteRemovesPetAndCascadesToAppointments(): void
    {
        $pet = $this->pets->create($this->owner, $this->data());
        $this->pdo->exec("INSERT INTO appointments (owner_id, pet_id, reason, appointment_date, appointment_time) VALUES ({$this->owner->id}, {$pet->id}, 'x', '2030-01-01', '10:00')");
        $this->pets->delete($this->owner, $pet->id);
        $this->assertCount(0, $this->pets->listFor($this->owner));
        $this->assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn());
    }

    public function testAdministratorMayDeleteAnyPet(): void
    {
        $pet = $this->pets->create($this->owner, $this->data());
        $this->pets->delete($this->admin, $pet->id);
        $this->assertCount(0, $this->pets->listFor($this->admin));
    }
}
