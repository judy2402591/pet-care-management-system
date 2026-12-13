<?php
declare(strict_types=1);

namespace PetCare\Core\Exceptions;

/** Raised when user input fails validation (HTTP 422). */
final class ValidationException extends HttpException
{
    public function __construct(string $message = 'The submitted data is not valid.')
    {
        parent::__construct($message, 422);
    }
}
