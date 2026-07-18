<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Broadcast;
use Maxclicks\Models\BroadcastAudienceGenerateResult;
use Maxclicks\Models\BroadcastMetrics;
use Maxclicks\Models\BroadcastRun;
use Maxclicks\Models\Deleted;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Create, schedule, and send mass broadcasts. */
final class BroadcastsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's broadcasts, newest first.
     *
     * @return Page<Broadcast>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/broadcasts',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Broadcast => Broadcast::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Creates a broadcast.
     *
     * @param array<string, mixed> $params contactSchema, name?, description?, scheduledFor?, audience?, content?
     */
    public function create(array $params, ?string $idempotencyKey = null): Broadcast
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/broadcasts',
            body: $params,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return Broadcast::fromArray($data);
    }

    /** Fetches a broadcast by id. */
    public function get(string $id): Broadcast
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/broadcasts/' . rawurlencode($id),
        ));

        return Broadcast::fromArray($data);
    }

    /**
     * Updates a broadcast. Content is not editable here. Rejected once sending has started.
     *
     * @param array<string, mixed> $params name?, description?, audience?, scheduledFor?
     */
    public function update(string $id, array $params): Broadcast
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'PATCH',
            path: '/broadcasts/' . rawurlencode($id),
            body: $params,
        ));

        return Broadcast::fromArray($data);
    }

    /** Deletes a broadcast. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/broadcasts/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /**
     * Sends the broadcast now, or schedules it. An empty body sends immediately.
     *
     * Throws {@see \Maxclicks\Exceptions\MaxclicksUnprocessableEntityException} with `$e->issues`
     * populated when the broadcast fails its readiness gate (`broadcast_invalid`).
     *
     * @param array<string, mixed> $params scheduledFor?
     */
    public function send(string $id, array $params = []): Broadcast
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/broadcasts/' . rawurlencode($id) . '/send',
            body: $params === [] ? null : $params,
        ));

        return Broadcast::fromArray($data);
    }

    /**
     * Generates a custom-filter audience from natural-language requirements (an AI operation).
     *
     * @param array<string, mixed> $params requirements
     */
    public function generateAudience(string $id, array $params): BroadcastAudienceGenerateResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/broadcasts/' . rawurlencode($id) . '/audience/generate',
            body: $params,
        ));

        return BroadcastAudienceGenerateResult::fromArray($data);
    }

    /**
     * Lists the broadcast's per-recipient runs.
     *
     * @return Page<BroadcastRun>
     */
    public function listRuns(string $id, ?int $limit = null, ?int $offset = null): Page
    {
        $path = '/broadcasts/' . rawurlencode($id) . '/runs';

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $path,
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): BroadcastRun => BroadcastRun::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches the broadcast's aggregated email metrics. */
    public function getMetrics(string $id): BroadcastMetrics
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/broadcasts/' . rawurlencode($id) . '/metrics',
        ));

        return BroadcastMetrics::fromArray($data);
    }
}
