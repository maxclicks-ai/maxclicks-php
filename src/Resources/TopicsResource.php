<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Topic;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage communication topics. */
final class TopicsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's communication topics.
     *
     * @return Page<Topic>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/topics',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Topic => Topic::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Creates a communication topic.
     *
     * @param array<string, mixed> $params name, description?, color?, channel?, private?
     */
    public function create(array $params, ?string $idempotencyKey = null): Topic
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/topics',
            body: $params,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return Topic::fromArray($data);
    }

    /** Fetches a topic by id. */
    public function get(string $id): Topic
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/topics/' . rawurlencode($id),
        ));

        return Topic::fromArray($data);
    }

    /**
     * Updates a topic. The channel is immutable.
     *
     * @param array<string, mixed> $params name?, description?, color?, private?
     */
    public function update(string $id, array $params): Topic
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'PATCH',
            path: '/topics/' . rawurlencode($id),
            body: $params,
        ));

        return Topic::fromArray($data);
    }

    /** Deletes a topic. Pass `force` to bypass the in-use check. */
    public function delete(string $id, bool $force = false): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/topics/' . rawurlencode($id),
            query: $force ? ['force' => 'true'] : [],
        ));

        return Deleted::fromArray($data);
    }
}
