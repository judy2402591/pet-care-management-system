<?php
declare(strict_types=1);

namespace PetCare\Models;

final class Appointment
{
    public const PENDING = 'Pending';
    public const CONFIRMED = 'Confirmed';
    public const REJECTED = 'Rejected';
    public const CANCELLED = 'Cancelled';
    public const REVIEW_STATUSES = [self::CONFIRMED, self::REJECTED];

    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly int $petId,
        public readonly string $date,
        public readonly string $time,
        public readonly string $reason,
        public readonly string $status,
        public readonly string $petName = '',
        public readonly string $ownerEmail = ''
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['owner_id'],
            (int) $row['pet_id'],
            (string) $row['appointment_date'],
            substr((string) $row['appointment_time'], 0, 5),
            $row['reason'],
            $row['status'],
            (string) ($row['pet_name'] ?? ''),
            (string) ($row['owner_email'] ?? '')
        );
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'owner_id' => $this->ownerId, 'petId' => $this->petId,
            'owner' => $this->ownerEmail, 'pet' => $this->petName, 'date' => $this->date,
            'time' => $this->time, 'reason' => $this->reason, 'status' => $this->status,
        ];
    }
}
