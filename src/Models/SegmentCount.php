<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The current match count of a segment against the total contacts of its schema. */
final class SegmentCount
{
    public function __construct(
        public readonly int $count,
        public readonly int $total,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            count: (int) ($data['count'] ?? 0),
            total: (int) ($data['total'] ?? 0),
        );
    }
}
