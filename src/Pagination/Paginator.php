<?php

declare(strict_types=1);

namespace Maxclicks\Pagination;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Pagination;

/**
 * Builds the first {@see Page} for a list endpoint and wires the closure that
 * fetches subsequent pages.
 *
 * @internal
 */
final class Paginator
{
    private const DEFAULT_LIMIT = 50;

    /**
     * @template T
     * @param callable(int, int): Request $requestBuilder Builds a page request given (limit, offset).
     * @param callable(array<array-key, mixed>): T $mapper Maps a raw item array into a model.
     * @return Page<T>
     */
    public static function fetch(
        HttpClient $http,
        callable $requestBuilder,
        callable $mapper,
        ?int $limit,
        ?int $offset,
    ): Page {
        $fetcher = static function (int $pageLimit, int $pageOffset) use (
            $http,
            $requestBuilder,
            $mapper,
            &$fetcher
        ): Page {
            $raw = $http->requestPage($requestBuilder($pageLimit, $pageOffset));

            $items = [];
            foreach ($raw['data'] as $item) {
                if (is_array($item)) {
                    $items[] = $mapper($item);
                }
            }

            /** @var callable(int, int): Page<T> $fetcher */
            return new Page(
                $items,
                Pagination::fromArray($raw['pagination']),
                $raw['warnings'],
                $fetcher,
            );
        };

        return $fetcher($limit ?? self::DEFAULT_LIMIT, $offset ?? 0);
    }
}
