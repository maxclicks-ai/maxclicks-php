<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;

/** Send stored message templates. */
final class TemplatesResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Sends a template to the recipient resolved from `data`. Renders and dispatches
     * synchronously with an empty response body; any warnings are delivered via the
     * configured `onWarning` callback (read from the `maxclicks-Warning-Message` header).
     *
     * @param array<string, mixed> $data Payload keyed by the template's expected data-representation properties.
     */
    public function send(string $templateId, array $data): void
    {
        $this->http->requestVoid(new Request(
            method: 'POST',
            path: '/templates/' . rawurlencode($templateId) . '/send',
            body: ['data' => $data === [] ? new \stdClass() : $data],
        ));
    }
}
