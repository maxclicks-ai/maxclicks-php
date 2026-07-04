<?php

declare(strict_types=1);

namespace Maxclicks\Pagination;

use Generator;
use IteratorAggregate;
use Maxclicks\Exceptions\MaxclicksException;
use Maxclicks\Models\Pagination;

/**
 * A single page of results that also lazily streams every item across all pages.
 *
 * ```php
 * $page = $mc->records->list('students');
 * $page->data;         // this page's items
 * $page->pagination;   // Pagination { limit, offset, totalCount, hasMore }
 * foreach ($page as $record) { ... }   // every item, auto-fetching pages
 * $all = $page->all(); // every item as an array
 * ```
 *
 * @template T
 * @implements IteratorAggregate<int, T>
 */
final class Page implements IteratorAggregate
{
    /** The largest offset the API accepts; auto-pagination stops before exceeding it. */
    private const MAX_OFFSET = 10_000;

    /**
     * @param list<T>                          $data       The items on this page.
     * @param Pagination                       $pagination Pagination metadata for this page.
     * @param list<string>|null                $warnings   Warnings the API returned for this page, if any.
     * @param callable(int, int): Page<T>      $fetcher    Fetches a page given (limit, offset).
     */
    public function __construct(
        public readonly array $data,
        public readonly Pagination $pagination,
        public readonly ?array $warnings,
        private readonly mixed $fetcher,
    ) {
    }

    /** Whether another page exists after this one. */
    public function hasNextPage(): bool
    {
        if (!$this->pagination->hasMore || $this->data === []) {
            return false;
        }

        return $this->pagination->offset + count($this->data) <= self::MAX_OFFSET;
    }

    /**
     * Fetches the next page. Throws if there is none (guard with {@see hasNextPage()}).
     *
     * @return Page<T>
     */
    public function getNextPage(): self
    {
        if (!$this->hasNextPage()) {
            throw new MaxclicksException('There is no next page.', code: 'no_next_page');
        }

        $nextOffset = $this->pagination->offset + count($this->data);

        return ($this->fetcher)($this->pagination->limit, $nextOffset);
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
