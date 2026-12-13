<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\Message;

final class MessageRepository extends Repository
{
    /** Messages the user sent or received, newest first. @return Message[] */
    public function findForUser(int $userId): array
    {
        $rows = $this->run(
            'SELECT m.*, s.name AS sender_name, r.name AS recipient_name
             FROM messages m
             JOIN users s ON s.id = m.sender_id
             JOIN users r ON r.id = m.recipient_id
             WHERE m.sender_id = ? OR m.recipient_id = ?
             ORDER BY m.created_at DESC, m.id DESC',
            [$userId, $userId]
        )->fetchAll();
        return array_map([Message::class, 'fromRow'], $rows);
    }

    public function create(int $senderId, int $recipientId, string $subject, string $body): int
    {
        $this->run(
            'INSERT INTO messages (sender_id, recipient_id, subject, body) VALUES (?, ?, ?, ?)',
            [$senderId, $recipientId, $subject, $body]
        );
        return $this->insertedId();
    }

    public function markRead(int $messageId, int $recipientId): void
    {
        $this->run('UPDATE messages SET is_read = 1 WHERE id = ? AND recipient_id = ?', [$messageId, $recipientId]);
    }
}
