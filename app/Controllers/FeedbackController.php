<?php
declare(strict_types=1);
namespace PetCare\Controllers;
use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Services\FeedbackService;
final class FeedbackController extends Controller
{
    public function __construct(private readonly FeedbackService $feedback) {}
    public function store(Request $request, User $user): Response { return $this->ok(['id' => $this->feedback->submit($user, $request->input())], 201); }
    public function index(Request $request, User $user): Response { return $this->ok(['feedback' => $this->feedback->list()]); }
}
