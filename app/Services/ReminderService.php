<?php
declare(strict_types=1);

namespace PetCare\Services;

use DateTimeImmutable;
use PetCare\Models\Appointment;
use PetCare\Repositories\AppointmentRepository;
use PetCare\Repositories\NotificationRepository;

/** Creates a notification 30 minutes before each confirmed appointment. */
final class ReminderService
{
    public const TITLE = 'PetCare appointment reminder';
    public const LEAD_MINUTES = 30;

    public function __construct(
        private readonly AppointmentRepository $appointments,
        private readonly NotificationRepository $notifications
    ) {
    }

    /** @return Appointment[] the appointments a reminder was created for */
    public function createDueReminders(DateTimeImmutable $now): array
    {
        $windowEnd = $now->modify('+' . self::LEAD_MINUTES . ' minutes');
        $candidates = $this->appointments->findConfirmedWithoutReminder($now->format('Y-m-d'), $windowEnd->format('Y-m-d'));

        $reminded = [];
        foreach ($candidates as $appointment) {
            $start = new DateTimeImmutable($appointment->date . ' ' . $appointment->time . ':00', $now->getTimezone());
            if ($start < $now || $start > $windowEnd) {
                continue;
            }
            if (!$this->notifications->existsForAppointment($appointment->id, self::TITLE)) {
                $this->notifications->create(
                    $appointment->ownerId,
                    $appointment->id,
                    self::TITLE,
                    "Reminder: {$appointment->petName}'s confirmed PetCare appointment is at {$appointment->time}.",
                    $now->format('Y-m-d H:i:s')
                );
            }
            $this->appointments->markReminderSent($appointment->id);
            $reminded[] = $appointment;
        }
        return $reminded;
    }
}
