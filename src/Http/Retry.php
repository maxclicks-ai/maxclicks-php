<?php

declare(strict_types=1);

namespace Maxclicks\Http;

/** Retry policy: which attempts may be retried, exponential backoff with full jitter, and Retry-After parsing. */
final class Retry
{
    private const BACKOFF_BASE_SECONDS = 0.5;
    private const BACKOFF_CAP_SECONDS = 8.0;

    /** @var list<string> Methods RFC 9110 defines as safe, so replaying one changes nothing. */
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS', 'TRACE'];

    /** Whether an HTTP status should be retried (rate limit and server errors). */
    public static function isRetryableStatus(int $status): bool
    {
        return $status === 429 || $status >= 500;
    }

    /** Whether the method has no side effects, making a replay harmless. */
    public static function isSafeMethod(string $method): bool
    {
        return in_array(strtoupper($method), self::SAFE_METHODS, true);
    }

    /**
     * Whether a failed attempt may be replayed.
     *
     * @param bool     $hasIdempotencyKey Whether the request carries an `Idempotency-Key`, which lets
     *                                    the server deduplicate a replay.
     * @param int|null $status            The response status, or null when the request never produced
     *                                    one (timeout or transport error).
     */
    public static function shouldRetry(string $method, bool $hasIdempotencyKey, ?int $status): bool
    {
        if ($status !== null && !self::isRetryableStatus($status)) {
            return false;
        }

        if (self::isSafeMethod($method) || $hasIdempotencyKey) {
            return true;
        }

        // A write with no Idempotency-Key cannot be deduplicated by the server, so replaying it can
        // send the same email or create the same record twice. A timeout, a transport error and a 5xx
        // all leave the outcome unknown, so they are surfaced to the caller instead of retried. A 429
        // is the one safe exception: the rate limiter rejects the request before the handler runs, so
        // the write provably never happened.
        return $status === 429;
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
