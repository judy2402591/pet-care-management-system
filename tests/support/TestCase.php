<?php
declare(strict_types=1);

namespace PetCare\Tests;

use Closure;
use RuntimeException;
use Throwable;

/** Minimal xUnit-style base class (no Composer / PHPUnit needed on XAMPP). */
abstract class TestCase
{
    protected function setUp(): void
    {
    }

    /** Runs every public test*() method; returns [passed, failures[]]. */
    final public function run(): array
    {
        $passed = 0;
        $failures = [];
        foreach (get_class_methods($this) as $method) {
            if (!str_starts_with($method, 'test')) {
                continue;
            }
            try {
                $this->setUp();
                $this->$method();
                $passed++;
                echo "  [PASS] $method\n";
            } catch (Throwable $e) {
                $failures[] = static::class . "::$method - " . $e->getMessage();
                echo "  [FAIL] $method - " . $e->getMessage() . "\n";
            }
        }
        return [$passed, $failures];
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(($message ? "$message: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
        }
    }

    protected function assertTrue(mixed $condition, string $message = 'expected true'): void
    {
        if ($condition !== true) {
            throw new RuntimeException($message);
        }
    }

    protected function assertFalse(mixed $condition, string $message = 'expected false'): void
    {
        $this->assertTrue($condition === false, $message);
    }

    protected function assertNull(mixed $value, string $message = 'expected null'): void
    {
        $this->assertTrue($value === null, $message);
    }

    protected function assertCount(int $expected, array $items, string $message = 'count'): void
    {
        $this->assertSame($expected, count($items), $message);
    }

    protected function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertTrue(str_contains($haystack, $needle), ($message ?: 'expected text to contain') . ": $needle");
    }

    /** @param class-string<Throwable> $class */
    protected function assertThrows(string $class, Closure $code, ?string $messageContains = null): void
    {
        try {
            $code();
        } catch (Throwable $e) {
            if (!$e instanceof $class) {
                throw new RuntimeException("expected $class, got " . $e::class . ': ' . $e->getMessage());
            }
            if ($messageContains !== null) {
                $this->assertContains($messageContains, $e->getMessage(), 'exception message');
            }
            return;
        }
        throw new RuntimeException("expected $class to be thrown");
    }
}
