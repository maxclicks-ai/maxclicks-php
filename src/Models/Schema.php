<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A schema describing a contact, object, or event record type. */
final class Schema
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly string $slug,
        public readonly string $name,
        public readonly string $namePlural,
        public readonly ?string $description,
        public readonly ?string $integrationVendorName,
        public readonly int $attributeCount,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            type: (string) ($data['type'] ?? ''),
            slug: (string) ($data['slug'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            namePlural: (string) ($data['namePlural'] ?? ''),
            description: isset($data['description']) ? (string) $data['description'] : null,
            integrationVendorName: isset($data['integrationVendorName']) ? (string) $data['integrationVendorName'] : null,
            attributeCount: (int) ($data['attributeCount'] ?? 0),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
        );
    }
}
