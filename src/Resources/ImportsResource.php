<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Import;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Bulk-import contact and object records from a file. */
final class ImportsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists a schema's imports, newest first.
     *
     * @return Page<Import>
     */
    public function list(string $schema, ?int $limit = null, ?int $offset = null): Page
    {
        $path = '/schemas/' . rawurlencode($schema) . '/imports';

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $path,
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Import => Import::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Starts an asynchronous import of records from a file URL. Contact and object schemas only.
     *
     * @param array<string, mixed> $input fileUrl, byteSize, fileName?, defaultTags?, defaultSubscriptions?
     */
    public function create(string $schema, array $input, ?string $idempotencyKey = null): Import
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/schemas/' . rawurlencode($schema) . '/imports',
            body: $input,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return Import::fromArray($data);
    }

    /** Fetches an import by id. */
    public function get(string $id): Import
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/imports/' . rawurlencode($id),
        ));

        return Import::fromArray($data);
    }

    /** Downloads the import's failure log as raw CSV text. */
    public function downloadFailureLog(string $id): string
    {
        $body = $this->http->request(new Request(
            method: 'GET',
            path: '/imports/' . rawurlencode($id) . '/failure-log',
        ));

        return is_string($body) ? $body : '';
    }

    /** Cancels a pending or running import. */
    public function cancel(string $id): Import
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/imports/' . rawurlencode($id) . '/cancel',
        ));

        return Import::fromArray($data);
    }
}
