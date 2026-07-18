<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

use Throwable;

/** 429 Too Many Requests: the per-key rate limit was exceeded. */
class MaxclicksRateLimitException extends MaxclicksApiException
{
    /**
     * @param array<string, string>|null $headers
     * @param float|null                 $retryAfterSeconds Seconds to wait before retrying, parsed from the
     *                                                       `Retry-After` header, or null.
     * @param list<string>|null          $issues
     */
    public function __construct(
        string $message,
        int $status,
        ?string $code = null,
        ?string $type = null,
        ?array $headers = null,
        mixed $raw = null,
        public readonly ?float $retryAfterSeconds = null,
        ?array $issues = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $code, $type, $headers, $raw, $issues, $previous);
    }
}
