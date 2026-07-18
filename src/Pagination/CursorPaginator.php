<?php

declare(strict_types=1);

namespace Maxclicks\Pagination;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\CursorPagination;

/**
 * Builds the first {@see CursorPage} for a cursor-paginated endpoint and wires
 * the closure that fetches subsequent pages by cursor.
 *
 * @internal
 */
final class CursorPaginator
{
    /**
     * @template T
     * @param callable(?string): Request $requestBuilder Builds a page request given a cursor (null = first page).
     * @param callable(array<array-key, mixed>): T $mapper Maps a raw item array into a model.
     * @return CursorPage<T>
     */
    public static function fetch(
        HttpClient $http,
        callable $requestBuilder,
        callable $mapper,
        ?string $cursor,
    ): CursorPage {
        $fetcher = static function (?string $pageCursor) use (
            $http,
            $requestBuilder,
            $mapper,
            &$fetcher
        ): CursorPage {
            $raw = $http->requestPage($requestBuilder($pageCursor));

            $items = [];
            foreach ($raw['data'] as $item) {
                if (is_array($item)) {
                    $items[] = $mapper($item);
                }
            }

            /** @var callable(?string): CursorPage<T> $fetcher */
            return new CursorPage(
                $items,
                CursorPagination::fromArray($raw['pagination']),
                $raw['warnings'],
                $fetcher,
            );
        };

        return $fetcher($cursor);
    }
}
