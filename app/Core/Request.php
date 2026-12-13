<?php
declare(strict_types=1);

namespace PetCare\Core;

/** Immutable view of the incoming HTTP request. */
final class Request
{
    /**
     * @param array<string,mixed>  $input   decoded JSON body (or form fields)
     * @param array<string,string> $headers lower-cased header names
     */
    public function __construct(
        private readonly string $method,
        private readonly string $action,
        private readonly array $input = [],
        private readonly array $headers = []
    ) {
    }

    public static function fromGlobals(): self
    {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[strtolower(str_replace('_', '-', substr($key, 5)))] = (string) $value;
            }
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            (string) ($_GET['action'] ?? ''),
            is_array($decoded) ? $decoded : $_POST,
            $headers
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function action(): string
    {
        return $this->action;
    }

    public function input(): array
    {
        return $this->input;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->input[$key] ?? $default;
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }
}
