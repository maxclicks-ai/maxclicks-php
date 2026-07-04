<?php

declare(strict_types=1);

namespace Maxclicks\Http;

/** Retry policy: which statuses to retry, exponential backoff with full jitter, and Retry-After parsing. */
final class Retry
{
    private const BACKOFF_BASE_SECONDS = 0.5;
    private const BACKOFF_CAP_SECONDS = 8.0;

    /** Whether an HTTP status should be retried (rate limit and server errors). */
    public static function isRetryableStatus(int $status): bool
    {
        return $status === 429 || $status >= 500;
    }

    /**
     * Full-jitter exponential backoff for a 0-based attempt number, in seconds.
     *
     * @param callable(): float $random A [0,1) source, injectable for deterministic tests.
     */
    public static function backoffSeconds(int $attempt, callable $random): float
    {
        $exponential = min(self::BACKOFF_CAP_SECONDS, self::BACKOFF_BASE_SECONDS * (2 ** $attempt));

        return $exponential * $random();
    }

    /**
     * Parses a `Retry-After` header into seconds. Accepts a delay in seconds or
     * an HTTP date. Returns null when absent or unparseable.
     */
    public static function parseRetryAfterSeconds(?string $headerValue, float $nowSeconds): ?float
    {
        if ($headerValue === null) {
            return null;
        }

        $trimmed = trim($headerValue);
        if ($trimmed === '') {
            return null;
        }

        if (is_numeric($trimmed)) {
            return max(0.0, (float) $trimmed);
        }

        $timestamp = strtotime($trimmed);
        if ($timestamp !== false) {
            return max(0.0, (float) $timestamp - $nowSeconds);
        }

        return null;
    }
}
