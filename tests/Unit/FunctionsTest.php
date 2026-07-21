<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the pure helper functions in includes/functions.php.
 *
 * These cover input sanitisation, formatting, URL safety, OTP/CSRF token
 * generation and validation logic that previously had no test coverage.
 */
class FunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        // Several helpers read/write $_SESSION; start from a clean slate.
        $_SESSION = [];
    }

    public function testSanitizeEscapesHtmlAndTrims(): void
    {
        $this->assertSame('&lt;script&gt;', sanitize('  <script>  '));
        $this->assertSame('a&amp;b', sanitize('a&b'));
        $this->assertSame('&quot;quoted&quot;', sanitize('"quoted"'));
    }

    /**
     * @dataProvider validUrlProvider
     */
    public function testIsValidUrlAcceptsHttpAndHttps(string $url): void
    {
        $this->assertTrue(isValidUrl($url));
    }

    public static function validUrlProvider(): array
    {
        return [
            ['http://example.com'],
            ['https://example.com/path?x=1'],
            ['https://sub.domain.co/a/b'],
        ];
    }

    /**
     * @dataProvider invalidUrlProvider
     */
    public function testIsValidUrlRejectsNonHttp(string $url): void
    {
        $this->assertFalse(isValidUrl($url));
    }

    public static function invalidUrlProvider(): array
    {
        return [
            ['not a url'],
            ['ftp://example.com'],
            ['javascript:alert(1)'],
            [''],
        ];
    }

    /**
     * @dataProvider formatCountProvider
     */
    public function testFormatCount($input, string $expected): void
    {
        $this->assertSame($expected, formatCount($input));
    }

    public static function formatCountProvider(): array
    {
        return [
            [0, '0'],
            [999, '999'],
            [1000, '1K'],
            [1500, '1.5K'],
            [28000, '28K'],
            [1000000, '1M'],
            [2500000, '2.5M'],
        ];
    }

    public function testGenerateOtpHasRequestedLengthAndIsNumeric(): void
    {
        $otp = generateOTP();
        $this->assertSame(6, strlen($otp));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        $otp4 = generateOTP(4);
        $this->assertSame(4, strlen($otp4));
        $this->assertMatchesRegularExpression('/^\d{4}$/', $otp4);
    }

    public function testSecureRandomBytesReturnsRequestedLength(): void
    {
        $this->assertSame(16, strlen(secureRandomBytes(16)));
        $this->assertSame(1, strlen(secureRandomBytes(1)));
    }

    public function testSecureRandomIntStaysWithinBounds(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $n = secureRandomInt(5, 10);
            $this->assertGreaterThanOrEqual(5, $n);
            $this->assertLessThanOrEqual(10, $n);
        }
    }

    public function testCsrfTokenGenerationAndVerification(): void
    {
        $token = generateCSRF();
        $this->assertNotEmpty($token);
        // Generating again returns the same token for the session.
        $this->assertSame($token, generateCSRF());
        $this->assertTrue(verifyCSRF($token));
        $this->assertFalse(verifyCSRF('wrong-token'));
    }

    public function testVerifyCsrfFalseWhenNoTokenInSession(): void
    {
        unset($_SESSION['csrf_token']);
        $this->assertFalse(verifyCSRF('anything'));
    }

    public function testTruncateShortensLongStrings(): void
    {
        $this->assertSame('short', truncate('short', 100));
        $this->assertSame(str_repeat('a', 10) . '…', truncate(str_repeat('a', 20), 10));
    }

    public function testTruncateKeepsStringsAtLimit(): void
    {
        $text = str_repeat('x', 10);
        $this->assertSame($text, truncate($text, 10));
    }

    public function testTimeAgoJustNow(): void
    {
        $this->assertSame('Just now', timeAgo(date('Y-m-d H:i:s')));
    }

    public function testTimeAgoReportsHoursAndDays(): void
    {
        $this->assertSame('2 hours ago', timeAgo(date('Y-m-d H:i:s', time() - 2 * 3600)));
        $this->assertSame('1 day ago', timeAgo(date('Y-m-d H:i:s', time() - 86400)));
        $this->assertSame('3 days ago', timeAgo(date('Y-m-d H:i:s', time() - 3 * 86400)));
    }

    /**
     * @dataProvider mimeExtensionProvider
     */
    public function testGetUploadExtensionForMime(string $mime, string $expected): void
    {
        $this->assertSame($expected, getUploadExtensionForMime($mime));
    }

    public static function mimeExtensionProvider(): array
    {
        return [
            ['image/jpeg', 'jpg'],
            ['image/pjpeg', 'jpg'],
            ['image/png', 'png'],
            ['image/x-png', 'png'],
            ['video/mp4', 'mp4'],
            ['video/webm', 'webm'],
            ['video/quicktime', 'mov'],
            ['application/pdf', ''],
            ['', ''],
        ];
    }

    public function testSafeRedirectUrlAllowsRelativePaths(): void
    {
        $this->assertSame('/dashboard', safeRedirectUrl('/dashboard'));
        $this->assertSame('foo/bar', safeRedirectUrl('foo/bar'));
    }

    public function testSafeRedirectUrlRejectsProtocolRelative(): void
    {
        $this->assertSame('', safeRedirectUrl('//evil.com/x'));
    }

    public function testSafeRedirectUrlRejectsExternalHost(): void
    {
        $this->assertSame('', safeRedirectUrl('https://evil.com/steal'));
    }

    public function testSafeRedirectUrlStripsCrlf(): void
    {
        $out = safeRedirectUrl("/ok\r\nSet-Cookie: x=1");
        // CR/LF/NUL must be removed to prevent header (response splitting) injection.
        $this->assertDoesNotMatchRegularExpression('/[\r\n\0]/', $out);
        $this->assertStringStartsWith('/ok', $out);
    }

    /**
     * @dataProvider passwordProvider
     */
    public function testValidatePasswordStrength(string $password, array $expectedErrorSubstrings): void
    {
        $errors = validatePasswordStrength($password);
        $this->assertCount(count($expectedErrorSubstrings), $errors);
        foreach ($expectedErrorSubstrings as $i => $needle) {
            $this->assertStringContainsString($needle, $errors[$i]);
        }
    }

    public static function passwordProvider(): array
    {
        return [
            'strong password'   => ['Str0ng!Pass', []],
            'too short'         => ['aB1!', ['at least 8 characters']],
            'missing uppercase' => ['lowercase1!', ['uppercase letter']],
            'missing lowercase' => ['UPPERCASE1!', ['lowercase letter']],
            'missing number'    => ['NoNumbers!', ['one number']],
            'missing special'   => ['NoSpecial1', ['special character']],
        ];
    }

    public function testDetermineModerationStatusApprovedWhenScoresLow(): void
    {
        $result = determineModerationStatusFromResult([
            'category_scores' => ['violence' => 0.1, 'hate' => 0.2],
        ]);
        $this->assertSame('approved', $result['status']);
        $this->assertEqualsWithDelta(0.2, $result['max_score'], 0.0001);
        $this->assertSame([], $result['top_categories']);
    }

    public function testDetermineModerationStatusFlaggedInMidRange(): void
    {
        $result = determineModerationStatusFromResult([
            'category_scores' => ['violence' => 0.6],
        ]);
        $this->assertSame('flagged', $result['status']);
        $this->assertArrayHasKey('violence', $result['top_categories']);
    }

    public function testDetermineModerationStatusRejectedAboveThreshold(): void
    {
        $result = determineModerationStatusFromResult([
            'category_scores' => ['hate' => 0.95],
        ]);
        $this->assertSame('rejected', $result['status']);
    }

    public function testDetermineModerationStatusHandlesBooleanCategories(): void
    {
        $result = determineModerationStatusFromResult([
            'categories' => ['violence' => true, 'hate' => false],
        ]);
        $this->assertSame('rejected', $result['status']);
        $this->assertEqualsWithDelta(1.0, $result['max_score'], 0.0001);
    }

    public function testIsLoggedInReflectsSession(): void
    {
        unset($_SESSION['user_id']);
        $this->assertFalse(isLoggedIn());
        $_SESSION['user_id'] = 42;
        $this->assertTrue(isLoggedIn());
    }

    public function testFlashMessageRoundTrip(): void
    {
        $this->assertNull(getFlash());
        setFlash('success', 'Saved!');
        $flash = getFlash();
        $this->assertSame(['type' => 'success', 'msg' => 'Saved!'], $flash);
        // Reading clears it.
        $this->assertNull(getFlash());
    }

    public function testTranslationFallsBackToKeyOrDefault(): void
    {
        $this->assertSame('Some Default', t('___missing_key___', 'Some Default'));
        $this->assertSame('___missing_key___', t('___missing_key___'));
    }
}
