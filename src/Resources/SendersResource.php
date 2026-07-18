<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Sender;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage saved sender profiles. */
final class SendersResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's senders.
     *
     * @return Page<Sender>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/senders',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Sender => Sender::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Creates a sender profile bound to a verified domain.
     *
     * @param array<string, mixed> $params name, code, domainId, description?
     */
    public function create(array $params, ?string $idempotencyKey = null): Sender
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/senders',
            body: $params,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return Sender::fromArray($data);
    }

    /** Fetches a sender by id. */
    public function get(string $id): Sender
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/senders/' . rawurlencode($id),
        ));

        return Sender::fromArray($data);
    }

    /**
     * Updates a sender's name, description, code, and/or domain.
     *
     * @param array<string, mixed> $params name?, description?, code?, domainId?
     */
    public function update(string $id, array $params): Sender
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'PATCH',
            path: '/senders/' . rawurlencode($id),
            body: $params,
        ));

        return Sender::fromArray($data);
    }

    /** Deletes a sender profile. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/senders/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }
}
