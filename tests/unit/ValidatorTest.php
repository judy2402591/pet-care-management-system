<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PetCare\Core\Exceptions\ValidationException;
use PetCare\Core\Validator;

final class ValidatorTest extends TestCase
{
    public function testEmailIsNormalized(): void
    {
        $this->assertSame('test@example.com', Validator::email('  TEST@Example.com '));
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->assertThrows(ValidationException::class, fn () => Validator::email('not-an-email'));
    }

    public function testRequiredStringIsTrimmed(): void
    {
        $this->assertSame('Bella', Validator::requiredString(' Bella ', 'Pet name', 100));
    }

    public function testRequiredStringRejectsEmptyAndTooLong(): void
    {
        $this->assertThrows(ValidationException::class, fn () => Validator::requiredString('   ', 'Name', 10));
        $this->assertThrows(ValidationException::class, fn () => Validator::requiredString(str_repeat('a', 11), 'Name', 10));
    }

    public function testRequiredStringMinimumLength(): void
    {
        $this->assertThrows(ValidationException::class, fn () => Validator::requiredString('A', 'Name', 10, 2), 'between 2 and 10');
    }

    public function testOptionalStringAllowsEmptyButLimitsLength(): void
    {
        $this->assertSame('', Validator::optionalString(null, 'Breed', 5));
        $this->assertThrows(ValidationException::class, fn () => Validator::optionalString('abcdef', 'Breed', 5));
    }

    public function testPasswordLength(): void
    {
        $this->assertSame('longenough', Validator::password('longenough'));
        $this->assertThrows(ValidationException::class, fn () => Validator::password('short'));
    }

    public function testOneOf(): void
    {
        $this->assertSame('Dog', Validator::oneOf('Dog', ['Dog', 'Cat'], 'species'));
        $this->assertThrows(ValidationException::class, fn () => Validator::oneOf('Dragon', ['Dog', 'Cat'], 'species'));
    }

    public function testPositiveInt(): void
    {
        $this->assertSame(7, Validator::positiveInt('7', 'ID'));
        $this->assertThrows(ValidationException::class, fn () => Validator::positiveInt('0', 'ID'));
        $this->assertThrows(ValidationException::class, fn () => Validator::positiveInt('abc', 'ID'));
        $this->assertThrows(ValidationException::class, fn () => Validator::positiveInt(null, 'ID'));
    }

    public function testDate(): void
    {
        $this->assertSame('2026-02-28', Validator::date('2026-02-28', 'Date'));
        $this->assertThrows(ValidationException::class, fn () => Validator::date('2026-02-30', 'Date'));
        $this->assertThrows(ValidationException::class, fn () => Validator::date('28/02/2026', 'Date'));
    }

    public function testTime(): void
    {
        $this->assertSame('09:30', Validator::time('09:30', 'Time'));
        $this->assertSame('09:30', Validator::time('09:30:15', 'Time'));
        $this->assertThrows(ValidationException::class, fn () => Validator::time('25:00', 'Time'));
    }
}
