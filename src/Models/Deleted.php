<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** Echoed by every delete endpoint. */
final class Deleted
{
    public function __construct(
        public readonly string $id,
        public readonly bool $deleted = true,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            deleted: (bool) ($data['deleted'] ?? true),
        );
    }
}
