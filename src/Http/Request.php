<?php

declare(strict_types=1);

namespace Maxclicks\Http;

/**
 * An internal description of a single API call, consumed by {@see HttpClient}.
 *
 * @internal
 */
final class Request
{
    /**
     * @param 'GET'|'POST'|'PATCH'|'PUT'|'DELETE'          $method
     * @param string                                       $path        Path under the base URL, beginning with `/`.
     *                                                                   Callers must URL-encode path segments.
     * @param array<string, scalar|array<int, scalar>|null> $query      Query parameters (arrays repeat the key).
     * @param mixed                                        $body        JSON request body, or null for none.
     * @param array<string, string>|null                  $formBody    application/x-www-form-urlencoded body, or null.
     * @param bool                                         $auth        When false, no Authorization header is sent.
     * @param list<int>                                    $acceptStatuses Non-2xx statuses to treat as success.
     * @param array<string, string>                        $headers     Extra request headers (e.g. `Idempotency-Key`).
     *                                                                   Cannot override `Authorization` or `Content-Type`.
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly mixed $body = null,
        public readonly ?array $formBody = null,
        public readonly bool $auth = true,
        public readonly array $acceptStatuses = [],
        public readonly array $headers = [],
    ) {
    }
}
