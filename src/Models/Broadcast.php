<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A mass email send to a filtered audience. */
final class Broadcast
{
    /**
     * @param array<string, mixed> $audience The resolved audience (all / segment / custom filter).
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly string $contactSchemaId,
        public readonly string $contactSchemaSlug,
        public readonly string $schedulingStatus,
        public readonly ?string $scheduledFor,
        public readonly ?string $sendingStartedAt,
        public readonly ?string $sendingFinishedAt,
        public readonly ?string $failureReason,
        public readonly array $audience,
        public readonly bool $hasContent,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $audience */
        $audience = isset($data['audience']) && is_array($data['audience']) ? $data['audience'] : ['type' => 'all'];

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            name: isset($data['name']) ? (string) $data['name'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            contactSchemaId: (string) ($data['contactSchemaId'] ?? ''),
            contactSchemaSlug: (string) ($data['contactSchemaSlug'] ?? ''),
            schedulingStatus: (string) ($data['schedulingStatus'] ?? ''),
            scheduledFor: isset($data['scheduledFor']) ? (string) $data['scheduledFor'] : null,
            sendingStartedAt: isset($data['sendingStartedAt']) ? (string) $data['sendingStartedAt'] : null,
            sendingFinishedAt: isset($data['sendingFinishedAt']) ? (string) $data['sendingFinishedAt'] : null,
            failureReason: isset($data['failureReason']) ? (string) $data['failureReason'] : null,
            audience: $audience,
            hasContent: (bool) ($data['hasContent'] ?? false),
        );
    }
}
