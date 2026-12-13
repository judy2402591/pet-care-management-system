<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Services\MessageService;

final class MessageController extends Controller
{
    public function __construct(private readonly MessageService $messages)
    {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->ok(['messages' => $this->toArrays($this->messages->listFor($user))]);
    }

    public function recipients(Request $request, User $user): Response
    {
        return $this->ok(['users' => array_map(
            static fn (User $owner): array => $owner->toArray(),
            $this->messages->recipientsFor($user)
        )]);
    }

    public function store(Request $request, User $user): Response
    {
        return $this->ok(['id' => $this->messages->send($user, $request->input())], 201);
    }

    public function markRead(Request $request, User $user): Response
    {
        $this->messages->markRead($user, $this->id($request));
        return $this->ok();
    }
}
