<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A named, AI-generated filter over a contact schema. */
final class Segment
{
    /**
     * @param int|null $matchingCount Live match count, present on create and on update-with-new-requirements only.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $contactSchemaId,
        public readonly string $contactSchemaSlug,
        public readonly string $requirements,
        public readonly string $conditionDescriptionMarkdown,
        public readonly ?string $integrationVendorName,
        public readonly ?int $matchingCount,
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
            contactSchemaId: (string) ($data['contactSchemaId'] ?? ''),
            contactSchemaSlug: (string) ($data['contactSchemaSlug'] ?? ''),
            requirements: (string) ($data['requirements'] ?? ''),
            conditionDescriptionMarkdown: (string) ($data['conditionDescriptionMarkdown'] ?? ''),
            integrationVendorName: isset($data['integrationVendorName']) ? (string) $data['integrationVendorName'] : null,
            matchingCount: isset($data['matchingCount']) ? (int) $data['matchingCount'] : null,
        );
    }
}
