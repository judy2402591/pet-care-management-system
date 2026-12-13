<?php
declare(strict_types=1);

namespace PetCare\Models;

final class MedicalRecord
{
    public const TYPES = ['Vaccination', 'Check-up', 'Medication', 'Dental care', 'Wellness', 'Other'];

    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly int $petId,
        public readonly string $type,
        public readonly string $details,
        public readonly string $date,
        public readonly ?string $nextDue,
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
            $row['record_type'],
            (string) ($row['details'] ?? ''),
            (string) $row['record_date'],
            !empty($row['next_due']) ? (string) $row['next_due'] : null,
            (string) ($row['pet_name'] ?? ''),
            (string) ($row['owner_email'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'owner_id' => $this->ownerId, 'owner' => $this->ownerEmail,
            'petId' => $this->petId, 'pet' => $this->petName, 'type' => $this->type,
            'details' => $this->details, 'date' => $this->date, 'next' => $this->nextDue,
        ];
    }
}
