<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use BackedEnum;
use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Schema;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;
use Maxclicks\Support\Coerce;

/** Read access to the space's schemas. */
final class SchemasResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's schemas, optionally filtered by one or more types.
     *
     * @param BackedEnum|string|array<int, BackedEnum|string>|null $type One or more of contact|object|event.
     * @return Page<Schema>
     */
    public function list(BackedEnum|string|array|null $type = null, ?int $limit = null, ?int $offset = null): Page
    {
        $typeValues = Coerce::stringListOrNull($type);

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/schemas',
                query: ['type' => $typeValues, 'limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Schema => Schema::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches a single schema by id or slug. */
    public function get(string $schema): Schema
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/schemas/' . rawurlencode($schema),
        ));

        return Schema::fromArray($data);
    }
}
