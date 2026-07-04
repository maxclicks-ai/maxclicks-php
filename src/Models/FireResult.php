<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The result of firing a single event. */
final class FireResult
{
    public function __construct(
        public readonly int $accepted,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(accepted: (int) ($data['accepted'] ?? 0));
    }
}
