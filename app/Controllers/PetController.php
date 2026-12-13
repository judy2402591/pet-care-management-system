<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Services\PetService;

final class PetController extends Controller
{
    public function __construct(private readonly PetService $pets)
    {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->ok(['pets' => $this->toArrays($this->pets->listFor($user))]);
    }

    public function store(Request $request, User $user): Response
    {
        $pet = $this->pets->create($user, $request->input());
        return $this->ok(['id' => $pet->id, 'pet' => $pet->toArray()], 201);
    }

    public function update(Request $request, User $user): Response
    {
        $pet = $this->pets->update($user, $this->id($request), $request->input());
        return $this->ok(['message' => 'Pet updated.', 'pet' => $pet->toArray()]);
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->pets->delete($user, $this->id($request));
        return $this->ok(['message' => 'Pet deleted.']);
    }
}
