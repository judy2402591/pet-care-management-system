<?php
declare(strict_types=1);

namespace PetCare\Models;

final class Pet
{
    public const SPECIES = ['Dog', 'Cat', 'Bird', 'Rabbit', 'Other'];

    public function __construct(
        public readonly int $id,
        public readonly int $ownerId,
        public readonly string $name,
        public readonly string $species,
        public readonly string $breed,
        public readonly string $age,
        public readonly string $notes,
        public readonly string $ownerName = '',
        public readonly string $ownerEmail = ''
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['owner_id'],
            $row['name'],
            $row['species'],
            (string) ($row['breed'] ?? ''),
            (string) ($row['age'] ?? ''),
            (string) ($row['notes'] ?? ''),
            (string) ($row['owner_name'] ?? ''),
            (string) ($row['owner_email'] ?? '')
        );
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->ownerId === $user->id;
    }

    public function canBeManagedBy(User $user): bool
    {
        return $user->isAdmin() || $this->isOwnedBy($user);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'owner_id' => $this->ownerId, 'name' => $this->name,
            'species' => $this->species, 'breed' => $this->breed, 'age' => $this->age,
            'notes' => $this->notes, 'owner' => $this->ownerEmail, 'ownerName' => $this->ownerName,
        ];
    }
}
