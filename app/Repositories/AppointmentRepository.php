<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\Appointment;
use PetCare\Models\User;

final class AppointmentRepository extends Repository
{
    private const SELECT = 'SELECT a.*, p.name AS pet_name, u.email AS owner_email
                            FROM appointments a
                            JOIN pets p ON p.id = a.pet_id
                            JOIN users u ON u.id = a.owner_id';

    /** @return Appointment[] */
    public function findAllFor(User $user): array
    {
        $sql = self::SELECT . ($user->isAdmin() ? '' : ' WHERE a.owner_id = ?') . ' ORDER BY a.appointment_date, a.appointment_time, a.id';
        $rows = $this->run($sql, $user->isAdmin() ? [] : [$user->id])->fetchAll();
        return array_map([Appointment::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Appointment
    {
        $row = $this->run(self::SELECT . ' WHERE a.id = ?', [$id])->fetch();
        return $row ? Appointment::fromRow($row) : null;
    }

    public function create(int $ownerId, int $petId, string $date, string $time, string $reason): Appointment
    {
        $this->run(
            'INSERT INTO appointments (owner_id, pet_id, reason, appointment_date, appointment_time, status)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$ownerId, $petId, $reason, $date, $time, Appointment::PENDING]
        );
        return $this->find($this->insertedId());
    }

    public function updateDetails(int $id, int $petId, string $date, string $time, string $reason): void
    {
        $this->run(
            'UPDATE appointments SET pet_id = ?, appointment_date = ?, appointment_time = ?, reason = ? WHERE id = ?',
            [$petId, $date, $time, $reason, $id]
        );
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->run('UPDATE appointments SET status = ? WHERE id = ?', [$status, $id]);
    }

    /**
     * Confirmed appointments whose reminder has not been created yet and that
     * fall between the two dates (inclusive). The exact time window is applied
     * by ReminderService.
     *
     * @return Appointment[]
     */
    public function findConfirmedWithoutReminder(string $fromDate, string $toDate): array
    {
        $rows = $this->run(
            self::SELECT . ' WHERE a.status = ? AND a.reminder_sent = 0 AND a.appointment_date BETWEEN ? AND ?',
            [Appointment::CONFIRMED, $fromDate, $toDate]
        )->fetchAll();
        return array_map([Appointment::class, 'fromRow'], $rows);
    }

    public function markReminderSent(int $id): void
    {
        $this->run('UPDATE appointments SET reminder_sent = 1 WHERE id = ?', [$id]);
    }
}
