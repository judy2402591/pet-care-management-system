<?php
declare(strict_types=1);

namespace PetCare\Controllers;

use PetCare\Core\Controller;
use PetCare\Core\Request;
use PetCare\Core\Response;
use PetCare\Models\User;
use PetCare\Services\ChatbotService;

final class ChatController extends Controller
{
    public function __construct(private readonly ChatbotService $chatbot)
    {
    }

    public function reply(Request $request, User $user): Response
    {
        return $this->ok(['reply' => $this->chatbot->reply($request->get('message'))]);
    }
}
