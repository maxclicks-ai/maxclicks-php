<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Unit;

use Maxclicks\Http\Retry;
use PHPUnit\Framework\TestCase;

final class RetryTest extends TestCase
{
    public function testRetryableStatuses(): void
    {
        self::assertTrue(Retry::isRetryableStatus(429));
        self::assertTrue(Retry::isRetryableStatus(500));
        self::assertTrue(Retry::isRetryableStatus(503));
        self::assertFalse(Retry::isRetryableStatus(400));
        self::assertFalse(Retry::isRetryableStatus(404));
        self::assertFalse(Retry::isRetryableStatus(200));
    }

    public function testSafeMethods(): void
    {
        self::assertTrue(Retry::isSafeMethod('GET'));
        self::assertTrue(Retry::isSafeMethod('head'));
        self::assertFalse(Retry::isSafeMethod('POST'));
        self::assertFalse(Retry::isSafeMethod('PATCH'));
        self::assertFalse(Retry::isSafeMethod('DELETE'));
    }

    public function testReadsAreAlwaysRetryable(): void
    {
        self::assertTrue(Retry::shouldRetry('GET', false, null));
        self::assertTrue(Retry::shouldRetry('GET', false, 503));
        self::assertTrue(Retry::shouldRetry('GET', false, 429));
        self::assertFalse(Retry::shouldRetry('GET', false, 404));
    }

    public function testKeylessWritesAreOnlyRetriedOnRateLimit(): void
    {
        self::assertFalse(Retry::shouldRetry('POST', false, null));
        self::assertFalse(Retry::shouldRetry('POST', false, 500));
        self::assertFalse(Retry::shouldRetry('POST', false, 503));
        self::assertFalse(Retry::shouldRetry('PATCH', false, null));
        self::assertFalse(Retry::shouldRetry('DELETE', false, 502));
        self::assertTrue(Retry::shouldRetry('POST', false, 429));
    }

    public function testKeyedWritesAreRetriedLikeReads(): void
    {
        self::assertTrue(Retry::shouldRetry('POST', true, null));
        self::assertTrue(Retry::shouldRetry('POST', true, 500));
        self::assertTrue(Retry::shouldRetry('POST', true, 429));
        self::assertFalse(Retry::shouldRetry('POST', true, 409));
        self::assertFalse(Retry::shouldRetry('POST', true, 422));
    }

    public function testBackoffGrowsExponentiallyAndIsCapped(): void
    {
        $full = static fn (): float => 1.0;
        self::assertEqualsWithDelta(0.5, Retry::backoffSeconds(0, $full), 0.0001);
        self::assertEqualsWithDelta(1.0, Retry::backoffSeconds(1, $full), 0.0001);
        self::assertEqualsWithDelta(2.0, Retry::backoffSeconds(2, $full), 0.0001);
        // Capped at 8 seconds regardless of attempt.
        self::assertEqualsWithDelta(8.0, Retry::backoffSeconds(20, $full), 0.0001);
    }

    public function testBackoffAppliesFullJitter(): void
    {
        $half = static fn (): float => 0.5;
        self::assertEqualsWithDelta(0.25, Retry::backoffSeconds(0, $half), 0.0001);
    }

    public function testParseRetryAfterSeconds(): void
    {
        self::assertSame(5.0, Retry::parseRetryAfterSeconds('5', 1000.0));
        self::assertNull(Retry::parseRetryAfterSeconds(null, 1000.0));
        self::assertNull(Retry::parseRetryAfterSeconds('   ', 1000.0));
    }

    public function testParseRetryAfterHttpDate(): void
    {
        $now = 1_700_000_000.0;
        $future = gmdate('D, d M Y H:i:s \G\M\T', (int) $now + 30);
        self::assertEqualsWithDelta(30.0, (float) Retry::parseRetryAfterSeconds($future, $now), 1.0);
    }
}
