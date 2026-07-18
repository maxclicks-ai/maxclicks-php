<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** Cursor pagination metadata returned by cursor-paginated lists (currently events). */
final class CursorPagination
{
    public function __construct(
        public readonly int $limit,
        public readonly ?string $nextCursor,
        public readonly bool $hasMore,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            limit: (int) ($data['limit'] ?? 0),
            nextCursor: isset($data['nextCursor']) ? (string) $data['nextCursor'] : null,
            hasMore: (bool) ($data['hasMore'] ?? false),
        );
    }
}
