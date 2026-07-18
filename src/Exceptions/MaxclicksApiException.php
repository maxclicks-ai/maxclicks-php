<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

use Throwable;

/** Base class for every error produced from an HTTP error response (status >= 400). */
class MaxclicksApiException extends MaxclicksException
{
    /**
     * @param array<string, string>|null $headers
     * @param list<string>|null          $issues
     */
    public function __construct(
        string $message,
        int $status,
        ?string $code = null,
        ?string $type = null,
        ?array $headers = null,
        mixed $raw = null,
        ?array $issues = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $code, $type, $headers, $raw, $issues, $previous);
    }
}
