<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Attribute;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Read access to a schema's attributes (base and custom). */
final class AttributesResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists a schema's attributes: base attributes first, then custom.
     *
     * @return Page<Attribute>
     */
    public function list(string $schema, ?int $limit = null, ?int $offset = null): Page
    {
        $basePath = '/schemas/' . rawurlencode($schema) . '/attributes';

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $basePath,
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Attribute => Attribute::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Fetches one attribute by `base:<key>`, a custom attribute id, or a raw key.
     *
     * @param string $attribute `base:<key>`, an attribute id, or a key.
     */
    public function get(string $schema, string $attribute): Attribute
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/schemas/' . rawurlencode($schema) . '/attributes/' . rawurlencode($attribute),
        ));

        return Attribute::fromArray($data);
    }
}
