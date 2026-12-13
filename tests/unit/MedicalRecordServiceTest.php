<?php
declare(strict_types=1);

namespace PetCare\Tests;

use DateTimeImmutable;
use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\NotFoundException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Models\Pet;
use PetCare\Models\User;
use PetCare\Repositories\MedicalRecordRepository;
use PetCare\Repositories\PetRepository;
use PetCare\Services\MedicalRecordService;

final class MedicalRecordServiceTest extends TestCase
{
    private MedicalRecordService $service;
    private User $admin;
    private User $owner;
    private Pet $pet;

    protected function setUp(): void
    {
        $pdo = TestDatabase::create();
        [$this->admin, $this->owner] = TestDatabase::seedUsers($pdo);
        $pets = new PetRepository($pdo);
        $this->pet = $pets->create($this->owner->id, ['name' => 'Bella', 'species' => 'Dog', 'breed' => '', 'age' => '', 'notes' => '']);
        $this->service = new MedicalRecordService(
            new MedicalRecordRepository($pdo),
            $pets,
            static fn (): DateTimeImmutable => new DateTimeImmutable('2030-06-15')
        );
    }

    private function data(array $override = []): array
    {
        return $override + ['petId' => $this->pet->id, 'type' => 'Vaccination', 'details' => 'Rabies', 'date' => '2030-06-01', 'next' => '2031-06-01'];
    }

    public function testAdminCreatesRecordForPetOwner(): void
    {
        $r = $this->service->create($this->admin, $this->data());
        $this->assertSame($this->owner->id, $r->ownerId);
        $this->assertSame('2031-06-01', $r->nextDue);
        $this->assertCount(1, $this->service->listFor($this->owner));
    }

    public function testOwnerCannotWriteRecords(): void
    {
        $this->assertThrows(AuthorizationException::class, fn () => $this->service->create($this->owner, $this->data()));
    }

    public function testValidationRules(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->admin, $this->data(['type' => 'Magic'])));
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->admin, $this->data(['date' => '2030-07-01'])), 'future');
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->admin, $this->data(['next' => '2030-05-01'])), 'before');
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->admin, $this->data(['petId' => 999])));
    }

    public function testNextDueIsOptional(): void
    {
        $this->assertNull($this->service->create($this->admin, $this->data(['next' => '']))->nextDue);
    }

    public function testUpdateAndDelete(): void
    {
        $r = $this->service->create($this->admin, $this->data());
        $this->assertSame('Check-up', $this->service->update($this->admin, $r->id, $this->data(['type' => 'Check-up']))->type);
        $this->service->delete($this->admin, $r->id);
        $this->assertThrows(NotFoundException::class, fn () => $this->service->delete($this->admin, $r->id));
    }
}
