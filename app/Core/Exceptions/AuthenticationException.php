<?php
declare(strict_types=1);

namespace PetCare\Core\Exceptions;

/** Raised when a request needs a signed-in user (HTTP 401). */
final class AuthenticationException extends HttpException
{
    public function __construct(string $message = 'Please sign in.')
    {
        parent::__construct($message, 401);
    }
}
