<?php

declare(strict_types=1);

namespace Maxclicks\Pagination;

use Generator;
use IteratorAggregate;
use Maxclicks\Exceptions\MaxclicksException;
use Maxclicks\Models\CursorPagination;

/**
 * A single page of a cursor-paginated list that also lazily streams every item
 * across all pages by following the `nextCursor`.
 *
 * ```php
 * $page = $mc->events->list('purchase-completed');
 * $page->data;         // this page's items
 * $page->pagination;   // CursorPagination { limit, nextCursor, hasMore }
 * foreach ($page as $event) { ... }   // every item, auto-fetching pages
 * $all = $page->all(); // every item as an array
 * ```
 *
 * @template T
 * @implements IteratorAggregate<int, T>
 */
final class CursorPage implements IteratorAggregate
{
    /**
     * @param list<T>                        $data       The items on this page.
     * @param CursorPagination               $pagination Cursor metadata for this page.
     * @param list<string>|null              $warnings   Warnings the API returned for this page, if any.
     * @param callable(?string): CursorPage<T> $fetcher   Fetches the next page given a cursor.
     */
    public function __construct(
        public readonly array $data,
        public readonly CursorPagination $pagination,
        public readonly ?array $warnings,
        private readonly mixed $fetcher,
    ) {
    }

    /** Whether another page exists after this one. */
    public function hasNextPage(): bool
    {
        return $this->pagination->hasMore
            && $this->pagination->nextCursor !== null
            && $this->data !== [];
    }

    /**
     * Fetches the next page. Throws if there is none (guard with {@see hasNextPage()}).
     *
     * @return CursorPage<T>
     */
    public function getNextPage(): self
    {
        if (!$this->hasNextPage()) {
            throw new MaxclicksException('There is no next page.', code: 'no_next_page');
        }

        return ($this->fetcher)($this->pagination->nextCursor);
    }

    /**
     * Iterates every item across every page, fetching subsequent pages on demand.
     *
     * @return Generator<int, T>
     */
    public function getIterator(): Generator
    {
        $page = $this;
        while (true) {
            foreach ($page->data as $item) {
                yield $item;
            }
            if (!$page->hasNextPage()) {
                return;
            }
            $page = $page->getNextPage();
        }
    }

    /**
     * Collects every item across every page into a single array.
     *
     * @return list<T>
     */
    public function all(): array
    {
        $items = [];
        foreach ($this as $item) {
            $items[] = $item;
        }

        return $items;
    }
}
