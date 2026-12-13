<?php
declare(strict_types=1);

namespace PetCare\Core\Exceptions;

/** Raised when the request clashes with existing data, e.g. duplicate email (HTTP 409). */
final class ConflictException extends HttpException
{
    public function __construct(string $message = 'The request conflicts with existing data.')
    {
        parent::__construct($message, 409);
    }
}
