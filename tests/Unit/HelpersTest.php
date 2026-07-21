<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use InputValidator;
use FileUploadHelper;
use CacheHelper;

/**
 * Unit tests for the reusable helper classes in includes/helpers.php:
 * InputValidator (validation), FileUploadHelper::formatFileSize and the
 * file-based CacheHelper. None of these require a database connection.
 */
class HelpersTest extends TestCase
{
    public function testValidateStringWithinBounds(): void
    {
        $result = InputValidator::validateString('  hello  ');
        $this->assertTrue($result['valid']);
        $this->assertSame('hello', $result['value']);
    }

    public function testValidateStringTooShort(): void
    {
        $result = InputValidator::validateString('ab', 3, 10);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Minimum length', $result['error']);
    }

    public function testValidateStringTooLong(): void
    {
        $result = InputValidator::validateString(str_repeat('a', 11), 1, 10);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Maximum length', $result['error']);
    }

    public function testValidateIntegerAcceptsWholeNumbers(): void
    {
        $result = InputValidator::validateInteger('42');
        $this->assertTrue($result['valid']);
        $this->assertSame(42, $result['value']);
    }

    public function testValidateIntegerRejectsNonNumeric(): void
    {
        $result = InputValidator::validateInteger('abc');
        $this->assertFalse($result['valid']);
        $this->assertSame('Must be a number', $result['error']);
    }

    public function testValidateIntegerRejectsFloats(): void
    {
        $result = InputValidator::validateInteger('4.5');
        $this->assertFalse($result['valid']);
        $this->assertSame('Must be a whole number', $result['error']);
    }

    public function testValidateEmailNormalisesAndValidates(): void
    {
        $result = InputValidator::validateEmail('  Person@Example.COM ');
        $this->assertTrue($result['valid']);
        $this->assertSame('person@example.com', $result['value']);
    }

    public function testValidateEmailRejectsBadFormat(): void
    {
        $result = InputValidator::validateEmail('not-an-email');
        $this->assertFalse($result['valid']);
        $this->assertSame('Invalid email format', $result['error']);
    }

    public function testValidateUrl(): void
    {
        $this->assertTrue(InputValidator::validateUrl('https://example.com')['valid']);
        $this->assertFalse(InputValidator::validateUrl('nope')['valid']);
    }

    public function testValidateEnum(): void
    {
        $allowed = ['user', 'admin', 'judge'];
        $this->assertTrue(InputValidator::validateEnum('admin', $allowed)['valid']);

        $invalid = InputValidator::validateEnum('root', $allowed);
        $this->assertFalse($invalid['valid']);
        $this->assertSame('Invalid selection', $invalid['error']);
    }

    public function testValidateEnumIsStrictAboutTypes(): void
    {
        // "1" (string) must not match 1 (int) because of the strict comparison.
        $this->assertFalse(InputValidator::validateEnum('1', [1, 2, 3])['valid']);
    }

    public function testValidateArrayKeys(): void
    {
        $ok = InputValidator::validateArrayKeys(['name' => 'x', 'email' => 'y'], ['name', 'email']);
        $this->assertTrue($ok['valid']);

        $missing = InputValidator::validateArrayKeys(['name' => 'x'], ['name', 'email', 'age']);
        $this->assertFalse($missing['valid']);
        $this->assertStringContainsString('email', $missing['error']);
        $this->assertStringContainsString('age', $missing['error']);
    }

    /**
     * @dataProvider fileSizeProvider
     */
    public function testFormatFileSize($bytes, string $expected): void
    {
        $this->assertSame($expected, FileUploadHelper::formatFileSize($bytes));
    }

    public static function fileSizeProvider(): array
    {
        return [
            [0, '0 Bytes'],
            [512, '512 Bytes'],
            [1024, '1 KB'],
            [1536, '1.5 KB'],
            [1048576, '1 MB'],
            [1073741824, '1 GB'],
        ];
    }
}
