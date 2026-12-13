<?php
declare(strict_types=1);

namespace PetCare\Services\Chat;

/** Strategy interface: one way of answering a chatbot question. */
interface ChatRule
{
    public function matches(string $message): bool;

    public function answer(): string;
}
