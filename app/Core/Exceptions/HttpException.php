<?php
declare(strict_types=1);

namespace PetCare\Core\Exceptions;

use RuntimeException;

/** Base class for errors that map directly to an HTTP status code. */
class HttpException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}
