<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/**
 * A schema attribute (base or custom). The `definition` is kept as a raw array
 * because its shape depends on the attribute type and sub-format.
 */
final class Attribute
{
    /**
     * @param array<string, mixed> $definition
     */
    public function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $description,
        public readonly ?string $sequence,
        public readonly array $definition,
        public readonly ?string $integrationVendorName,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $definition */
        $definition = is_array($data['definition'] ?? null) ? $data['definition'] : [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            key: (string) ($data['key'] ?? ''),
            label: (string) ($data['label'] ?? ''),
            description: isset($data['description']) ? (string) $data['description'] : null,
            sequence: isset($data['sequence']) ? (string) $data['sequence'] : null,
            definition: $definition,
            integrationVendorName: isset($data['integrationVendorName']) ? (string) $data['integrationVendorName'] : null,
            createdAt: isset($data['createdAt']) ? (string) $data['createdAt'] : null,
            updatedAt: isset($data['updatedAt']) ? (string) $data['updatedAt'] : null,
        );
    }

    /** The attribute type from its definition (for example `string`, `email`, `evaluated`). */
    public function type(): ?string
    {
        $type = $this->definition['type'] ?? null;

        return is_string($type) ? $type : null;
    }

    /** Whether this is a platform base attribute (its id is `base:<key>`). */
    public function isBase(): bool
    {
        return str_starts_with($this->id, 'base:');
    }
}
