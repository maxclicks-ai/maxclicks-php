<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Domain;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage sending domains. Most write operations require an admin key. */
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

    /**
     * Registers a domain and provisions its SES resources. Returns the DNS records to publish.
     *
     * @param array<string, mixed> $params name, customReturnPath?
     */
    public function create(array $params, ?string $idempotencyKey = null): Domain
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/domains',
            body: $params,
            headers: $idempotencyKey !== null ? ['Idempotency-Key' => $idempotencyKey] : [],
        ));

        return Domain::fromArray($data);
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

    /** Deletes a domain and tears down its SES resources. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/domains/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /** Re-checks the domain's DNS records and refreshes its verification state. */
    public function verify(string $id): Domain
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/domains/' . rawurlencode($id) . '/verify',
        ));

        return Domain::fromArray($data);
    }
}
