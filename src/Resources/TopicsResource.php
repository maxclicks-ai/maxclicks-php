<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Topic;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Read communication topics. */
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
}
