<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controllee;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Core\Session;
use PetCare\Models\User;
use PetCare\Services\AuthService;



final class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth, private readonly Session $session)
    {
    }

    public function login(Request $request): Response
    {
        $user = $this->auth->authenticate($request->input());
        return $this->startSession($user, 200);
    }


    public function register(Request $request): Response
    {
        $user = $this->auth->register($request->input());
        return $this->startSession($user, 201);
    }

    public function logout(Request $request): Response
    {
        $this->session->logout();
        return $this->ok();
    }

    public function me(Request $request): Response
    {
        $user = $this->session->user();
        return $this->ok([
            'user' => $user?->toArray(),
            'csrf' => $user ? $this->session->csrfToken() : null,
        ]);
    }

    private function startSession(User $user, int $status): Response
    {
        $csrf = $this->session->login($user);
        return $this->ok(['user' => $user->toArray(), 'csrf' => $csrf], $status);
    }
}
