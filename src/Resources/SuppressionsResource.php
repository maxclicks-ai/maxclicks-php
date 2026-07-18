<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use BackedEnum;
use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Suppression;
use Maxclicks\Models\SuppressionBatchCreateResult;
use Maxclicks\Models\SuppressionBatchDeleteResult;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;
use Maxclicks\Support\Coerce;

/** Manage the space's email suppression (do-not-contact) list. Requires an admin key. */
final class SuppressionsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists suppressions (global and space-scoped), optionally filtered to one identifier.
     *
     * @param string|null $identifier When given, returns only suppressions for this email address.
     * @return Page<Suppression>
     */
    public function list(?string $identifier = null, ?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/contacts/suppressions',
                query: ['identifier' => $identifier, 'limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Suppression => Suppression::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Suppresses an email identifier for the space.
     *
     * @param string            $identifier The email address to suppress.
     * @param BackedEnum|string $reason     `manual` or `legal`.
     */
    public function create(string $identifier, BackedEnum|string $reason, ?string $notes = null): Suppression
    {
        $body = [
            'identifier' => $identifier,
            'reason' => Coerce::stringOrNull($reason),
        ];
        if ($notes !== null) {
            $body['notes'] = $notes;
        }

        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/contacts/suppressions',
            body: $body,
        ));

        return Suppression::fromArray($data);
    }

    /**
     * Suppresses up to 100 identifiers in one call. Always responds 200; inspect the
     * per-item results and summary. An identifier already suppressed for the same reason
     * is reported as `exists`, not a failure.
     *
     * @param list<array<string, mixed>> $suppressions Each `{ identifier, reason, notes? }`.
     */
    public function batchCreate(array $suppressions, ?string $idempotencyKey = null): SuppressionBatchCreateResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/contacts/suppressions/batch',
            body: ['suppressions' => array_values($suppressions)],
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return SuppressionBatchCreateResult::fromArray($data);
    }

    /**
     * Removes up to 100 suppressions by id in one call. Always responds 200; inspect the
     * per-item results and summary.
     *
     * @param list<string> $ids
     */
    public function batchDelete(array $ids, ?string $idempotencyKey = null): SuppressionBatchDeleteResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/contacts/suppressions/batch-remove',
            body: ['ids' => array_values($ids)],
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return SuppressionBatchDeleteResult::fromArray($data);
    }

    /** Fetches a single suppression by id. */
    public function get(string $id): Suppression
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/contacts/suppressions/' . rawurlencode($id),
        ));

        return Suppression::fromArray($data);
    }

    /** Removes a suppression by id, re-allowing communication to that identifier. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/contacts/suppressions/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }
}
