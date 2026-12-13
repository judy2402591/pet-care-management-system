<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Core\Session;
use PetCare\Models\User;
use PetCare\Services\AppointmentService;
use PetCare\Services\MedicalRecordService;
use PetCare\Services\PetService;

/** Read-only aggregate used by the front end to render every page after sign-in. */
final class DashboardController extends Controller
{
    public function __construct(
        private readonly PetService $pets,
        private readonly AppointmentService $appointments,
        private readonly MedicalRecordService $records,
        private readonly Session $session
    ) {
    }

    public function bootstrap(Request $request, User $user): Response
    {
        return $this->ok([
            'user'  => $user->toArray(),
            'csrf'  => $this->session->csrfToken(),
            'state' => [
                'pets'         => $this->toArrays($this->pets->listFor($user)),
                'appointments' => $this->toArrays($this->appointments->listFor($user)),
                'records'      => $this->toArrays($this->records->listFor($user)),
            ],
        ]);
    }
}
