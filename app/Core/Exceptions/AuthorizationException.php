<?php
declare(strict_types=1);

namespace PetCare\Core\Exceptions;

/** Raised when the signed-in role may not perform an action (HTTP 403). */
final class AuthorizationException extends HttpException
{
    public function __construct(string $message = 'You are not allowed to do that.')
    {
        parent::__construct($message, 403);
    }
}
