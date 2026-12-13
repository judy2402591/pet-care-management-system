<?php
declare(strict_types=1);

namespace PetCare\Core;

use DateTimeImmutable;
use PetCare\Core\Exceptions\ValidationException;

/**
 * Server-side data validation. Every method either returns the cleaned value
 * or throws a ValidationException with a user-friendly message.
 */
final class Validator
{
    public static function requiredString(mixed $value, string $field, int $max, int $min = 1): string
    {
        $value = trim((string) $value);
        $length = mb_strlen($value);
        if ($length < $min || $length > $max) {
            throw new ValidationException($min > 1
                ? "$field must be between $min and $max characters."
                : "$field is required and must be at most $max characters.");
        }
        return $value;
    }

    public static function optionalString(mixed $value, string $field, int $max): string
    {
        $value = trim((string) ($value ?? ''));
        if (mb_strlen($value) > $max) {
            throw new ValidationException("$field must be at most $max characters.");
        }
        return $value;
    }

    public static function email(mixed $value): string
    {
        $email = strtolower(trim((string) $value));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new ValidationException('Enter a valid email address.');
        }
        return $email;
    }

    public static function password(mixed $value): string
    {
        $password = (string) $value;
        if (strlen($password) < 8 || strlen($password) > 200) {
            throw new ValidationException('Password must be between 8 and 200 characters.');
        }
        return $password;
    }

    /** @param string[] $allowed */
    public static function oneOf(mixed $value, array $allowed, string $field): string
    {
        $value = trim((string) $value);
        if (!in_array($value, $allowed, true)) {
            throw new ValidationException("Choose a valid value for $field.");
        }
        return $value;
    }

    public static function positiveInt(mixed $value, string $field): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || $int < 1) {
            throw new ValidationException("A valid $field is required.");
        }
        return $int;
    }

    /** Returns the date as Y-m-d. */
    public static function date(mixed $value, string $field): string
    {
        $value = trim((string) $value);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new ValidationException("$field must be a valid date (YYYY-MM-DD).");
        }
        return $value;
    }

    /** Returns the time as HH:MM. */
    public static function time(mixed $value, string $field): string
    {
        $value = trim((string) $value);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
            throw new ValidationException("$field must be a valid time (HH:MM).");
        }
        return substr($value, 0, 5);
    }
}
