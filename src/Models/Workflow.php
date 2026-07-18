<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** An automation workflow. */
final class Workflow
{
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly bool $paused,
        public readonly bool $isDirty,
        public readonly bool $published,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            name: isset($data['name']) ? (string) $data['name'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            paused: (bool) ($data['paused'] ?? false),
            isDirty: (bool) ($data['isDirty'] ?? false),
            published: (bool) ($data['published'] ?? false),
        );
    }
}
