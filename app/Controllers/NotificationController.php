<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Repositories\NotificationRepository;

final class NotificationController extends Controller
{
    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->ok(['notifications' => $this->toArrays($this->notifications->findUnreadFor($user->id))]);
    }

    public function markRead(Request $request, User $user): Response
    {
        $this->notifications->markRead($this->id($request), $user->id);
        return $this->ok();
    }
}
