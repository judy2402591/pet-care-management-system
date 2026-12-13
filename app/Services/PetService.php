<?php
declare(strict_types=1);

namespace PetCare\Services;

use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\NotFoundException;
use PetCare\Core\Validator;
use PetCare\Models\Pet;
use PetCare\Models\User;
use PetCare\Repositories\PetRepository;

final class PetService
{
    public function __construct(private readonly PetRepository $pets)
    {
    }

    /** @return Pet[] */
    public function listFor(User $user): array
    {
        return $this->pets->findAllFor($user);
    }

    public function create(User $user, array $data): Pet
    {
        if ($user->isAdmin()) {
            throw new AuthorizationException('Administrators cannot create owner pet profiles.');
        }
        return $this->pets->create($user->id, $this->clean($data));
    }

    public function update(User $user, int $id, array $data): Pet
    {
        $this->findManageable($user, $id);
        $this->pets->update($id, $this->clean($data));
        return $this->pets->find($id);
    }

    public function delete(User $user, int $id): void
    {
        $this->findManageable($user, $id);
        $this->pets->delete($id);
    }

    /** A pet the user may not manage is reported as "not found" so IDs cannot be probed. */
    private function findManageable(User $user, int $id): Pet
    {
        $pet = $this->pets->find($id);
        if ($pet === null || !$pet->canBeManagedBy($user)) {
            throw new NotFoundException('Pet not found or access denied.');
        }
        return $pet;
    }

    /** @return array{name:string,species:string,breed:string,age:string,notes:string} */
    private function clean(array $data): array
    {
        return [
            'name'    => Validator::requiredString($data['name'] ?? '', 'Pet name', 100),
            'species' => Validator::oneOf($data['species'] ?? '', Pet::SPECIES, 'species'),
            'breed'   => Validator::optionalString($data['breed'] ?? '', 'Breed', 100),
            'age'     => Validator::optionalString($data['age'] ?? '', 'Age', 40),
            'notes'   => Validator::optionalString($data['notes'] ?? '', 'Notes', 2000),
        ];
    }
}
