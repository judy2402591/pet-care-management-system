<?php
declare(strict_types=1);

namespace PetCare\Models;

final class Notification
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $title,
        public readonly string $message,
        public readonly string $scheduledFor
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self((int) $row['id'], (int) $row['user_id'], $row['title'], $row['message'], (string) $row['scheduled_for']);
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'message' => $this->message, 'scheduled_for' => $this->scheduledFor];
    }
}
