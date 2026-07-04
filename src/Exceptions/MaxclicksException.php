<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Base class for every error thrown by the SDK. Catch this to handle any SDK
 * failure; catch a subclass to handle a specific failure mode.
 */
class MaxclicksException extends RuntimeException
{
    /**
     * @param int|null                    $status  HTTP status code, when the failure came from an HTTP response.
     * @param string|null                 $code    Stable machine-readable error code, or null.
     * @param string|null                 $type    Coarse error category (`invalid_request_error` / `api_error`), or null.
     * @param array<string, string>|null  $headers Response headers, when available.
     * @param mixed                       $raw     The raw parsed response body (or transport cause), for debugging.
     */
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $code = null,
        public readonly ?string $type = null,
        public readonly ?array $headers = null,
        public readonly mixed $raw = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
