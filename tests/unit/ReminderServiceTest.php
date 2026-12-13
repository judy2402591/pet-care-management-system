<?php
declare(strict_types=1);

namespace PetCare\Tests;

use DateTimeImmutable;
use PDO;
use PetCare\Models\Appointment;
use PetCare\Repositories\AppointmentRepository;
use PetCare\Repositories\NotificationRepository;
use PetCare\Repositories\PetRepository;
use PetCare\Services\ReminderService;

final class ReminderServiceTest extends TestCase
{
    private PDO $pdo;
    private ReminderService $service;
    private AppointmentRepository $appointments;
    private int $petId;
    private int $ownerId;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::create();
        [, $owner] = TestDatabase::seedUsers($this->pdo);
        $this->ownerId = $owner->id;
        $this->petId = (new PetRepository($this->pdo))->create($owner->id, ['name' => 'Bella', 'species' => 'Dog', 'breed' => '', 'age' => '', 'notes' => ''])->id;
        $this->appointments = new AppointmentRepository($this->pdo);
        $this->service = new ReminderService($this->appointments, new NotificationRepository($this->pdo));
    }

    private function confirmed(string $date, string $time): int
    {
        $a = $this->appointments->create($this->ownerId, $this->petId, $date, $time, 'Check-up');
        $this->appointments->updateStatus($a->id, Appointment::CONFIRMED);
        return $a->id;
    }

    public function testRemindsOnlyInsideTheThirtyMinuteWindow(): void
    {
        $this->confirmed('2030-01-01', '10:20');   // 20 minutes away -> reminder
        $this->confirmed('2030-01-01', '11:00');   // 60 minutes away -> too early
        $this->confirmed('2030-01-01', '09:30');   // already started -> ignored
        $reminded = $this->service->createDueReminders(new DateTimeImmutable('2030-01-01 10:00:00'));
        $this->assertCount(1, $reminded);
        $this->assertSame('10:20', $reminded[0]->time);
    }

    public function testReminderIsOnlyCreatedOnce(): void
    {
        $this->confirmed('2030-01-01', '10:20');
        $now = new DateTimeImmutable('2030-01-01 10:00:00');
        $this->service->createDueReminders($now);
        $this->assertCount(0, $this->service->createDueReminders($now->modify('+1 minute')));
        $this->assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM notifications')->fetchColumn());
    }

    public function testPendingAppointmentsGetNoReminder(): void
    {
        $this->appointments->create($this->ownerId, $this->petId, '2030-01-01', '10:10', 'Check-up');
        $this->assertCount(0, $this->service->createDueReminders(new DateTimeImmutable('2030-01-01 10:00:00')));
    }

    public function testNotificationIsVisibleToTheOwner(): void
    {
        $this->confirmed('2030-01-01', '10:10');
        $this->service->createDueReminders(new DateTimeImmutable('2030-01-01 10:00:00'));
        $unread = (new NotificationRepository($this->pdo))->findUnreadFor($this->ownerId);
        $this->assertCount(1, $unread);
        $this->assertContains('Bella', $unread[0]->message);
    }

    public function testReminderCrossesMidnight(): void
    {
        $this->confirmed('2030-01-02', '00:10');
        $this->assertCount(1, $this->service->createDueReminders(new DateTimeImmutable('2030-01-01 23:50:00')));
    }
}
