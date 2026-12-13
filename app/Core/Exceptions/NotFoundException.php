<?php
declare(strict_types=1);

namespace PetCare\Core\Exceptions;

/** Raised when a resource does not exist or is not visible to the caller (HTTP 404). */
final class NotFoundException extends HttpException
{
    public function __construct(string $message = 'The requested item was not found.')
    {
        parent::__construct($message, 404);
    }
}
