<?php
declare(strict_types=1);

namespace PetCare\Repositories;

use PetCare\Models\Pet;
use PetCare\Models\User;

final class PetRepository extends Repository
{
    private const SELECT = 'SELECT p.*, u.name AS owner_name, u.email AS owner_email
                            FROM pets p JOIN users u ON u.id = p.owner_id';

    /** Administrators see every pet, owners only their own. @return Pet[] */
    public function findAllFor(User $user): array
    {
        $sql = self::SELECT . ($user->isAdmin() ? '' : ' WHERE p.owner_id = ?') . ' ORDER BY p.created_at DESC, p.id DESC';
        $rows = $this->run($sql, $user->isAdmin() ? [] : [$user->id])->fetchAll();
        return array_map([Pet::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Pet
    {
        $row = $this->run(self::SELECT . ' WHERE p.id = ?', [$id])->fetch();
        return $row ? Pet::fromRow($row) : null;
    }

    /** @param array{name:string,species:string,breed:string,age:string,notes:string} $data */
    public function create(int $ownerId, array $data): Pet
    {
        $this->run(
            'INSERT INTO pets (owner_id, name, species, breed, age, notes) VALUES (?, ?, ?, ?, ?, ?)',
            [$ownerId, $data['name'], $data['species'], $data['breed'], $data['age'], $data['notes']]
        );
        return $this->find($this->insertedId());
    }

    /** @param array{name:string,species:string,breed:string,age:string,notes:string} $data */
    public function update(int $id, array $data): void
    {
        $this->run(
            'UPDATE pets SET name = ?, species = ?, breed = ?, age = ?, notes = ? WHERE id = ?',
            [$data['name'], $data['species'], $data['breed'], $data['age'], $data['notes'], $id]
        );
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM pets WHERE id = ?', [$id]);
    }
}
