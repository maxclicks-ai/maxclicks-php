<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;

/** Trigger workflows through their incoming-webhook steps. */
final class WorkflowsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Starts a workflow run from an incoming-webhook step. `body` is validated
     * server-side against the step's configured JSON schema. The response body is
     * empty; any warnings are delivered via the configured `onWarning` callback.
     *
     * Errors from this endpoint may arrive as plain text rather than the JSON
     * envelope; the SDK maps them to the same typed exceptions regardless.
     *
     * @param string               $reference The incoming-webhook step's reference id.
     * @param array<string, mixed> $body
     */
    public function trigger(string $reference, array $body = []): void
    {
        $this->http->requestVoid(new Request(
            method: 'POST',
            path: '/workflows/' . rawurlencode($reference),
            body: $body === [] ? new \stdClass() : $body,
        ));
    }
}
