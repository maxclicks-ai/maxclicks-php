<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

use Error;
use RuntimeException;
use Throwable;

/**
 * Base class for every error thrown by the SDK. Catch this to handle any SDK
 * failure; catch a subclass to handle a specific failure mode.
 *
 * The stable machine-readable error code is exposed as `$e->code`. It is backed
 * by {@see $errorCode} rather than a real `code` property because the built-in
 * {@see \Exception::$code} occupies that name with an incompatible (integer) type.
 *
 * @property-read string|null $code Stable machine-readable error code, or null.
 */
class MaxclicksException extends RuntimeException
{
    private readonly ?string $errorCode;

    /**
     * @param int|null                   $status  HTTP status code, when the failure came from an HTTP response.
     * @param string|null                $code    Stable machine-readable error code, or null. Read it back as `$e->code`.
     * @param string|null                $type    Coarse error category (`invalid_request_error` / `api_error`), or null.
     * @param array<string, string>|null $headers Response headers, when available.
     * @param list<string>|null          $issues  Detailed validation problems, when the API returned `error.issues`.
     * @param mixed                      $raw     The raw parsed response body (or transport cause), for debugging.
     */
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        ?string $code = null,
        public readonly ?string $type = null,
        public readonly ?array $headers = null,
        public readonly mixed $raw = null,
        public readonly ?array $issues = null,
        ?Throwable $previous = null,
    ) {
        $this->errorCode = $code;
        parent::__construct($message, 0, $previous);
    }

    public function __get(string $name): mixed
    {
        if ($name === 'code') {
            return $this->errorCode;
        }

        throw new Error(sprintf('Undefined property: %s::$%s', static::class, $name));
    }

    public function __isset(string $name): bool
    {
        return $name === 'code' && $this->errorCode !== null;
    }
}
