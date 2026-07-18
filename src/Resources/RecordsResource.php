<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use BackedEnum;
use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\AuditTrailEntry;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Record;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;
use Maxclicks\Support\Coerce;

/** Create, read, update, and delete contact and object records within a schema. */
final class RecordsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Strictly creates a record (never updates an existing one). Any input `id` is ignored.
     *
     * @param array<string, mixed> $input Flat input; base fields and custom attribute keys.
     */
    public function create(string $schema, array $input, ?string $idempotencyKey = null): Record
    {
        return $this->toRecord($this->http->request(new Request(
            method: 'POST',
            path: '/schemas/' . rawurlencode($schema) . '/records',
            body: $input,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        )));
    }

    /**
     * Creates or updates a record by identity (contact: id/userId/email/phone; object: id/externalId).
     *
     * @param array<string, mixed> $input
     */
    public function upsert(string $schema, array $input, ?string $idempotencyKey = null): Record
    {
        return $this->toRecord($this->http->request(new Request(
            method: 'POST',
            path: '/schemas/' . rawurlencode($schema) . '/records/upsert',
            body: $input,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        )));
    }

    /**
     * Lists records in a schema, oldest first.
     *
     * @return Page<Record>
     */
    public function list(string $schema, ?int $limit = null, ?int $offset = null): Page
    {
        $basePath = '/schemas/' . rawurlencode($schema) . '/records';

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $basePath,
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Record => Record::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches one record by its platform id. */
    public function get(string $schema, string $id): Record
    {
        return $this->toRecord($this->http->request(new Request(
            method: 'GET',
            path: '/schemas/' . rawurlencode($schema) . '/records/' . rawurlencode($id),
        )));
    }

    /**
     * Partially updates a record. An explicit `null` clears a nullable field.
     *
     * @param array<string, mixed> $input
     */
    public function update(string $schema, string $id, array $input): Record
    {
        return $this->toRecord($this->http->request(new Request(
            method: 'PATCH',
            path: '/schemas/' . rawurlencode($schema) . '/records/' . rawurlencode($id),
            body: $input,
        )));
    }

    /** Deletes a record by its platform id. */
    public function delete(string $schema, string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/schemas/' . rawurlencode($schema) . '/records/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /**
     * Lists a contact's consent audit trail, newest first.
     *
     * @return Page<AuditTrailEntry>
     */
    public function auditTrail(
        string $schema,
        string $id,
        BackedEnum|string|null $channel = null,
        ?int $limit = null,
        ?int $offset = null,
    ): Page {
        $basePath = '/schemas/' . rawurlencode($schema) . '/records/' . rawurlencode($id) . '/audit-trail';
        $channelValue = Coerce::stringOrNull($channel);

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $basePath,
                query: ['channel' => $channelValue, 'limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): AuditTrailEntry => AuditTrailEntry::fromArray($item),
            $limit,
            $offset,
        );
    }

    private function toRecord(mixed $data): Record
    {
        /** @var array<string, mixed> $data */
        $data = is_array($data) ? $data : [];

        return Record::fromArray($data);
    }
}
