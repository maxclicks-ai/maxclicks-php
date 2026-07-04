<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** Pagination metadata returned alongside every paginated list. */
final class Pagination
{
    public function __construct(
        public readonly int $limit,
        public readonly int $offset,
        public readonly int $totalCount,
        public readonly bool $hasMore,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            limit: (int) ($data['limit'] ?? 0),
            offset: (int) ($data['offset'] ?? 0),
            totalCount: (int) ($data['totalCount'] ?? 0),
            hasMore: (bool) ($data['hasMore'] ?? false),
        );
    }
}
