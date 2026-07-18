<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A communication topic contacts can subscribe to within a channel. */
final class Topic
{
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $color,
        public readonly string $channel,
        public readonly bool $private,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            description: isset($data['description']) ? (string) $data['description'] : null,
            color: (string) ($data['color'] ?? ''),
            channel: (string) ($data['channel'] ?? 'email'),
            private: (bool) ($data['private'] ?? false),
        );
    }
}
