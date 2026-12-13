<?php
declare(strict_types=1);

namespace PetCare\Services;

use Closure;
use DateTimeImmutable;
use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\NotFoundException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Core\Validator;
use PetCare\Models\Appointment;
use PetCare\Models\User;
use PetCare\Repositories\AppointmentRepository;
use PetCare\Repositories\PetRepository;

final class AppointmentService
{
    private readonly Closure $clock;

    /** @param Closure|null $clock returns the current DateTimeImmutable (injectable for tests) */
    public function __construct(
        private readonly AppointmentRepository $appointments,
        private readonly PetRepository $pets,
        ?Closure $clock = null
    ) {
        $this->clock = $clock ?? static fn (): DateTimeImmutable => new DateTimeImmutable('now');
    }

    /** @return Appointment[] */
    public function listFor(User $user): array
    {
        return $this->appointments->findAllFor($user);
    }

    public function create(User $owner, array $data): Appointment
    {
        $this->requireOwner($owner);
        $clean = $this->clean($owner, $data);
        return $this->appointments->create($owner->id, $clean['petId'], $clean['date'], $clean['time'], $clean['reason']);
    }

    /** Owners may reschedule their own request while it is still pending. */
    public function update(User $owner, int $id, array $data): Appointment
    {
        $this->requireOwner($owner);
        $appointment = $this->findOwnedPending($owner, $id);
        $clean = $this->clean($owner, $data);
        $this->appointments->updateDetails($appointment->id, $clean['petId'], $clean['date'], $clean['time'], $clean['reason']);
        return $this->appointments->find($id);
    }

    public function cancel(User $owner, int $id): Appointment
    {
        $this->requireOwner($owner);
        $appointment = $this->findOwnedPending($owner, $id);
        $this->appointments->updateStatus($appointment->id, Appointment::CANCELLED);
        return $this->appointments->find($id);
    }

    /** Administrator decision on a pending request. */
    public function review(User $admin, int $id, mixed $status): Appointment
    {
        if (!$admin->isAdmin()) {
            throw new AuthorizationException('Administrator access required.');
        }
        $status = Validator::oneOf($status, Appointment::REVIEW_STATUSES, 'status');
        $appointment = $this->appointments->find($id);
        if ($appointment === null) {
            throw new NotFoundException('Appointment not found.');
        }
        if (!$appointment->isPending()) {
            throw new ValidationException('Only pending requests can be reviewed.');
        }
        $this->appointments->updateStatus($id, $status);
        return $this->appointments->find($id);
    }

    private function requireOwner(User $user): void
    {
        if ($user->isAdmin()) {
            throw new AuthorizationException('Administrators review requests; they cannot create them.');
        }
    }

    private function findOwnedPending(User $owner, int $id): Appointment
    {
        $appointment = $this->appointments->find($id);
        if ($appointment === null || $appointment->ownerId !== $owner->id) {
            throw new NotFoundException('Appointment not found.');
        }
        if (!$appointment->isPending()) {
            throw new ValidationException('Only pending requests can be changed.');
        }
        return $appointment;
    }

    /** @return array{petId:int,date:string,time:string,reason:string} */
    private function clean(User $owner, array $data): array
    {
        $petId = Validator::positiveInt($data['petId'] ?? null, 'pet');
        $pet = $this->pets->find($petId);
        if ($pet === null || !$pet->isOwnedBy($owner)) {
            throw new ValidationException('Choose one of your own pets.');
        }
        $date = Validator::date($data['date'] ?? '', 'Appointment date');
        if ($date < ($this->clock)()->format('Y-m-d')) {
            throw new ValidationException('The appointment date cannot be in the past.');
        }
        return [
            'petId'  => $petId,
            'date'   => $date,
            'time'   => Validator::time($data['time'] ?? '', 'Appointment time'),
            'reason' => Validator::requiredString($data['reason'] ?? '', 'Reason', 180),
        ];
    }
}
