<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\Notification;

final class NotificationRepository extends Repository
{
    /** Delivered but unread notifications. @return Notification[] */
    public function findUnreadFor(int $userId, int $limit = 20): array
    {
        $rows = $this->run(
            'SELECT id, user_id, title, message, scheduled_for FROM notifications
             WHERE user_id = ? AND sent_at IS NOT NULL AND is_read = 0
             ORDER BY scheduled_for DESC, id DESC LIMIT ' . (int) $limit,
            [$userId]
        )->fetchAll();
        return array_map([Notification::class, 'fromRow'], $rows);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->run('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function existsForAppointment(int $appointmentId, string $title): bool
    {
        return (bool) $this->run(
            'SELECT 1 FROM notifications WHERE appointment_id = ? AND title = ?',
            [$appointmentId, $title]
        )->fetchColumn();
    }

    public function create(int $userId, int $appointmentId, string $title, string $message, string $when): void
    {
        $this->run(
            'INSERT INTO notifications (user_id, appointment_id, title, message, scheduled_for, sent_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $appointmentId, $title, $message, $when, $when]
        );
    }
}
