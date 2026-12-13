<?php
declare(strict_types=1);

namespace PetCare\Services\Chat;

/** Answers when the message contains any of its keywords. */
final class KeywordRule implements ChatRule
{
    /** @param string[] $keywords */
    public function __construct(private readonly array $keywords, private readonly string $answer)
    {
    }

    public function matches(string $message): bool
    {
        foreach ($this->keywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }
        return false;
    }

    public function answer(): string
    {
        return $this->answer;
    }
}
