<?php
declare(strict_types=1);

namespace PetCare\Services;

use PetCare\Core\Exceptions\AuthorizationException;
use PetCare\Core\Exceptions\ValidationException;
use PetCare\Core\Validator;
use PetCare\Models\Message;
use PetCare\Models\User;
use PetCare\Repositories\MessageRepository;
use PetCare\Repositories\UserRepository;

final class MessageService
{
    public function __construct(
        private readonly MessageRepository $messages,
        private readonly UserRepository $users
    ) {
    }

    /** @return Message[] */
    public function listFor(User $user): array
    {
        return $this->messages->findForUser($user->id);
    }

    /** @return User[] */
    public function recipientsFor(User $user): array
    {
        if (!$user->isAdmin()) {
            throw new AuthorizationException('Administrator access required.');
        }
        return $this->users->findOwners();
    }

    /** Owners always write to the administrator; administrators pick an owner. */
    public function send(User $sender, array $data): int
    {
        $subject = Validator::requiredString($data['subject'] ?? '', 'Subject', 160);
        $body = Validator::requiredString($data['body'] ?? '', 'Message', 5000);

        if ($sender->isAdmin()) {
            $recipient = $this->users->findById((int) ($data['recipient_id'] ?? 0));
            if ($recipient === null || $recipient->isAdmin()) {
                throw new ValidationException('Choose a valid pet owner.');
            }
            $recipientId = $recipient->id;
        } else {
            $recipientId = $this->users->firstAdminId();
            if ($recipientId === null) {
                throw new ValidationException('No administrator account is configured.');
            }
        }
        return $this->messages->create($sender->id, $recipientId, $subject, $body);
    }

    public function markRead(User $user, int $messageId): void
    {
        $this->messages->markRead($messageId, $user->id);
    }
}
