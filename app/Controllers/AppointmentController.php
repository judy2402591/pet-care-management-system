<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Services\AppointmentService;

final class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentService $appointments)
    {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->ok(['appointments' => $this->toArrays($this->appointments->listFor($user))]);
    }

    public function store(Request $request, User $user): Response
    {
        $appointment = $this->appointments->create($user, $request->input());
        return $this->ok(['id' => $appointment->id, 'appointment' => $appointment->toArray()], 201);
    }

    public function update(Request $request, User $user): Response
    {
        $appointment = $this->appointments->update($user, $this->id($request), $request->input());
        return $this->ok(['appointment' => $appointment->toArray()]);
    }

    public function cancel(Request $request, User $user): Response
    {
        $appointment = $this->appointments->cancel($user, $this->id($request));
        return $this->ok(['appointment' => $appointment->toArray()]);
    }

    public function review(Request $request, User $user): Response
    {
        $appointment = $this->appointments->review($user, $this->id($request), $request->get('status'));
        return $this->ok(['appointment' => $appointment->toArray()]);
    }
}
