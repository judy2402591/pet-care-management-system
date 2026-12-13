<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\MedicalRecord;
use PetCare\Models\User;

final class MedicalRecordRepository extends Repository
{
    private const SELECT = 'SELECT r.*, p.name AS pet_name, u.email AS owner_email
                            FROM medical_records r
                            JOIN pets p ON p.id = r.pet_id
                            JOIN users u ON u.id = r.owner_id';

    /** @return MedicalRecord[] */
    public function findAllFor(User $user): array
    {
        $sql = self::SELECT . ($user->isAdmin() ? '' : ' WHERE r.owner_id = ?') . ' ORDER BY r.record_date DESC, r.id DESC';
        $rows = $this->run($sql, $user->isAdmin() ? [] : [$user->id])->fetchAll();
        return array_map([MedicalRecord::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?MedicalRecord
    {
        $row = $this->run(self::SELECT . ' WHERE r.id = ?', [$id])->fetch();
        return $row ? MedicalRecord::fromRow($row) : null;
    }

    public function create(int $ownerId, int $petId, string $type, string $details, string $date, ?string $nextDue): MedicalRecord
    {
        $this->run(
            'INSERT INTO medical_records (owner_id, pet_id, record_type, details, record_date, next_due)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$ownerId, $petId, $type, $details, $date, $nextDue]
        );
        return $this->find($this->insertedId());
    }

    public function update(int $id, int $ownerId, int $petId, string $type, string $details, string $date, ?string $nextDue): void
    {
        $this->run(
            'UPDATE medical_records
             SET owner_id = ?, pet_id = ?, record_type = ?, details = ?, record_date = ?, next_due = ?
             WHERE id = ?',
            [$ownerId, $petId, $type, $details, $date, $nextDue, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM medical_records WHERE id = ?', [$id]);
    }
}
