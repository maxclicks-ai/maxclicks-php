<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Template;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Read and send stored message templates. */
final class TemplatesResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's templates, newest first.
     *
     * @return Page<Template>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/templates',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Template => Template::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches a template by id. */
    public function get(string $id): Template
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/templates/' . rawurlencode($id),
        ));

        return Template::fromArray($data);
    }

    /**
     * Sends a template to the recipient resolved from `data`. Renders and dispatches
     * synchronously with an empty response body; any warnings are delivered via the
     * configured `onWarning` callback (read from the `maxclicks-Warning-Message` header).
     *
     * @param array<string, mixed> $data Payload keyed by the template's expected data-representation properties.
     */
    public function send(string $templateId, array $data, ?string $idempotencyKey = null): void
    {
        $this->http->requestVoid(new Request(
            method: 'POST',
            path: '/templates/' . rawurlencode($templateId) . '/send',
            body: ['data' => $data === [] ? new \stdClass() : $data],
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));
    }
}
