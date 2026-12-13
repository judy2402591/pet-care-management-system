<?php
declare(strict_types=1);

namespace PetCare\Services;

use Closure;
use DateTimeImmutable;
use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\NotFoundException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Core\Validator;
use PetCare\Models\MedicalRecord;
use PetCare\Models\User;
use PetCare\Repositories\MedicalRecordRepository;
use PetCare\Repositories\PetRepository;

final class MedicalRecordService
{
    private readonly Closure $clock;

    public function __construct(
        private readonly MedicalRecordRepository $records,
        private readonly PetRepository $pets,
        ?Closure $clock = null
    ) {
        $this->clock = $clock ?? static fn (): DateTimeImmutable => new DateTimeImmutable('now');
    }

    /** @return MedicalRecord[] */
    public function listFor(User $user): array
    {
        return $this->records->findAllFor($user);
    }

    public function create(User $admin, array $data): MedicalRecord
    {
        $this->requireAdmin($admin);
        $clean = $this->clean($data);
        return $this->records->create(
            $clean['ownerId'], $clean['petId'], $clean['type'], $clean['details'], $clean['date'], $clean['next']
        );
    }

    public function update(User $admin, int $id, array $data): MedicalRecord
    {
        $this->requireAdmin($admin);
        $this->find($id);
        $clean = $this->clean($data);
        $this->records->update(
            $id, $clean['ownerId'], $clean['petId'], $clean['type'], $clean['details'], $clean['date'], $clean['next']
        );
        return $this->find($id);
    }

    public function delete(User $admin, int $id): void
    {
        $this->requireAdmin($admin);
        $this->find($id);
        $this->records->delete($id);
    }

    private function find(int $id): MedicalRecord
    {
        $record = $this->records->find($id);
        if ($record === null) {
            throw new NotFoundException('Care record not found.');
        }
        return $record;
    }

    private function requireAdmin(User $user): void
    {
        if (!$user->isAdmin()) {
            throw new AuthorizationException('Administrator access required.');
        }
    }

    /** @return array{ownerId:int,petId:int,type:string,details:string,date:string,next:?string} */
    private function clean(array $data): array
    {
        $petId = Validator::positiveInt($data['petId'] ?? null, 'pet');
        $pet = $this->pets->find($petId);
        if ($pet === null) {
            throw new ValidationException('Choose a registered pet.');
        }
        $date = Validator::date($data['date'] ?? '', 'Record date');
        if ($date > ($this->clock)()->format('Y-m-d')) {
            throw new ValidationException('The record date cannot be in the future.');
        }
        $next = trim((string) ($data['next'] ?? ''));
        $next = $next === '' ? null : Validator::date($next, 'Next due date');
        if ($next !== null && $next < $date) {
            throw new ValidationException('The next due date cannot be before the record date.');
        }
        return [
            'ownerId' => $pet->ownerId,
            'petId'   => $petId,
            'type'    => Validator::oneOf($data['type'] ?? '', MedicalRecord::TYPES, 'record type'),
            'details' => Validator::optionalString($data['details'] ?? '', 'Details', 2000),
            'date'    => $date,
            'next'    => $next,
        ];
    }
}
