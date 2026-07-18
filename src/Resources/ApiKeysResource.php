<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\ApiKey;
use Maxclicks\Models\ApiKeyWithSecret;
use Maxclicks\Models\Deleted;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage the space's API keys. Requires an admin key. */
final class ApiKeysResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's API keys. Secret values are never included.
     *
     * @return Page<ApiKey>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/api-keys',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): ApiKey => ApiKey::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Creates an API key. The plaintext secret is returned once, in {@see ApiKeyWithSecret::$key}.
     *
     * @param array<string, mixed> $params name?
     */
    public function create(array $params = []): ApiKeyWithSecret
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/api-keys',
            body: $params === [] ? null : $params,
        ));

        return ApiKeyWithSecret::fromArray($data);
    }

    /** Deletes (revokes) an API key. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/api-keys/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }
}
