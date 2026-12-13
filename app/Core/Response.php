<?php
declare(strict_types=1);

namespace PetCare\Core;

/** A response produced by a controller; sending it is the router's job. */
final class Response
{
    public function __construct(
        private readonly array $body,
        private readonly int $status = 200
    ) {
    }

    public static function json(array $body, int $status = 200): self
    {
        return new self($body, $status);
    }

    public static function error(string $message, int $status): self
    {
        return new self(['ok' => false, 'message' => $message], $status);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): array
    {
        return $this->body;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
