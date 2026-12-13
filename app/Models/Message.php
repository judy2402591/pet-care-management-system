<?php
declare(strict_types=1);

namespace PetCare\Models;

final class Message
{
    public function __construct(
        public readonly int $id,
        public readonly int $senderId,
        public readonly int $recipientId,
        public readonly string $subject,
        public readonly string $body,
        public readonly bool $isRead,
        public readonly string $createdAt,
        public readonly string $senderName = '',
        public readonly string $recipientName = ''
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['sender_id'],
            (int) $row['recipient_id'],
            $row['subject'],
            $row['body'],
            (bool) $row['is_read'],
            (string) $row['created_at'],
            (string) ($row['sender_name'] ?? ''),
            (string) ($row['recipient_name'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'subject' => $this->subject, 'body' => $this->body,
            'is_read' => $this->isRead ? 1 : 0, 'created_at' => $this->createdAt,
            'sender_id' => $this->senderId, 'recipient_id' => $this->recipientId,
            'sender_name' => $this->senderName, 'recipient_name' => $this->recipientName,
        ];
    }
}
