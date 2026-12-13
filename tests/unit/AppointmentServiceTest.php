<?php
declare(strict_types=1);

namespace PetCare\Tests;

use DateTimeImmutable;
use PDO;
use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\NotFoundException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Models\Appointment;
use PetCare\Models\Pet;
use PetCare\Models\User;
use PetCare\Repositories\AppointmentRepository;
use PetCare\Repositories\PetRepository;
use PetCare\Repositories\UserRepository;
use PetCare\Services\AppointmentService;

final class AppointmentServiceTest extends TestCase
{
    private AppointmentService $service;
    private User $admin;
    private User $owner;
    private User $other;
    private Pet $pet;
    private Pet $otherPet;

    protected function setUp(): void
    {
        $pdo = TestDatabase::create();
        [$this->admin, $this->owner] = TestDatabase::seedUsers($pdo);
        $this->other = (new UserRepository($pdo))->create('Other', 'other@petcare.test', 'Other123!');
        $pets = new PetRepository($pdo);
        $blank = ['breed' => '', 'age' => '', 'notes' => ''];
        $this->pet = $pets->create($this->owner->id, ['name' => 'Bella', 'species' => 'Dog'] + $blank);
        $this->otherPet = $pets->create($this->other->id, ['name' => 'Milo', 'species' => 'Cat'] + $blank);
        $fixedNow = static fn (): DateTimeImmutable => new DateTimeImmutable('2030-06-15 08:00:00');
        $this->service = new AppointmentService(new AppointmentRepository($pdo), $pets, $fixedNow);
    }

    private function data(array $override = []): array
    {
        return $override + ['petId' => $this->pet->id, 'date' => '2030-06-20', 'time' => '10:30', 'reason' => 'General check-up'];
    }

    public function testCreateStartsPending(): void
    {
        $a = $this->service->create($this->owner, $this->data());
        $this->assertSame(Appointment::PENDING, $a->status);
        $this->assertSame('Bella', $a->petName);
        $this->assertSame('10:30', $a->time);
    }

    public function testTodayIsAllowedButPastDateIsNot(): void
    {
        $this->service->create($this->owner, $this->data(['date' => '2030-06-15']));
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->owner, $this->data(['date' => '2030-06-14'])), 'past');
    }

    public function testCannotBookSomeoneElsesPet(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->owner, $this->data(['petId' => $this->otherPet->id])));
    }

    public function testValidation(): void
    {
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->owner, $this->data(['time' => '99:99'])));
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->owner, $this->data(['reason' => ''])));
        $this->assertThrows(ValidationException::class, fn () => $this->service->create($this->owner, $this->data(['date' => 'tomorrow'])));
    }

    public function testAdministratorCannotCreate(): void
    {
        $this->assertThrows(AuthorizationException::class, fn () => $this->service->create($this->admin, $this->data()));
    }

    public function testOwnerCanRescheduleAndCancelWhilePending(): void
    {
        $a = $this->service->create($this->owner, $this->data());
        $updated = $this->service->update($this->owner, $a->id, $this->data(['time' => '14:00']));
        $this->assertSame('14:00', $updated->time);
        $this->assertSame(Appointment::CANCELLED, $this->service->cancel($this->owner, $a->id)->status);
    }

    public function testOtherOwnerCannotCancel(): void
    {
        $a = $this->service->create($this->owner, $this->data());
        $this->assertThrows(NotFoundException::class, fn () => $this->service->cancel($this->other, $a->id));
    }

    public function testAdminReviewConfirmsAndLocksTheRequest(): void
    {
        $a = $this->service->create($this->owner, $this->data());
        $this->assertSame(Appointment::CONFIRMED, $this->service->review($this->admin, $a->id, 'Confirmed')->status);
        $this->assertThrows(ValidationException::class, fn () => $this->service->review($this->admin, $a->id, 'Rejected'), 'pending');
        $this->assertThrows(ValidationException::class, fn () => $this->service->cancel($this->owner, $a->id), 'pending');
    }

    public function testReviewRequiresAdminAndValidStatus(): void
    {
        $a = $this->service->create($this->owner, $this->data());
        $this->assertThrows(AuthorizationException::class, fn () => $this->service->review($this->owner, $a->id, 'Confirmed'));
        $this->assertThrows(ValidationException::class, fn () => $this->service->review($this->admin, $a->id, 'Cancelled'));
    }

    public function testListIsScopedByRole(): void
    {
        $this->service->create($this->owner, $this->data());
        $this->assertCount(1, $this->service->listFor($this->owner));
        $this->assertCount(0, $this->service->listFor($this->other));
        $this->assertCount(1, $this->service->listFor($this->admin));
    }
}
