<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Template;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Author and send stored message templates. */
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

    /**
     * Creates a template.
     *
     * @param array<string, mixed> $params transactional, content, recipientDataPath, expectedDataRepresentation,
     *                                      name?, description?, from?, communicationTopicId?, attributeExpansions?
     */
    public function create(array $params, ?string $idempotencyKey = null): Template
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/templates',
            body: $params,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return Template::fromArray($data);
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
     * Updates a template.
     *
     * @param array<string, mixed> $params any subset of the create fields
     */
    public function update(string $id, array $params): Template
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'PATCH',
            path: '/templates/' . rawurlencode($id),
            body: $params,
        ));

        return Template::fromArray($data);
    }

    /** Deletes a template. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/templates/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /** Duplicates a template, returning the new copy. */
    public function duplicate(string $id, ?string $idempotencyKey = null): Template
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/templates/' . rawurlencode($id) . '/duplicate',
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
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
