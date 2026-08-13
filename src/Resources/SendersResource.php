<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Sender;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Read saved sender profiles. */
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
}
