<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Domain;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Read the space's sending domains. */
final class DomainsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's domains. List items omit DNS records; call {@see get()} for them.
     *
     * @return Page<Domain>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/domains',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Domain => Domain::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches a domain by id, with live-checked DNS records. */
    public function get(string $id): Domain
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/domains/' . rawurlencode($id),
        ));

        return Domain::fromArray($data);
    }
}
