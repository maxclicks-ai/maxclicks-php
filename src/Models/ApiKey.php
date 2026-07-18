<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** An API key belonging to the space. The secret value is never returned here. */
class ApiKey
{
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly ?string $name,
        public readonly string $keyDisplay,
        public readonly ?string $spaceId,
        public readonly ?string $createdViaApiKeyId,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            name: isset($data['name']) ? (string) $data['name'] : null,
            keyDisplay: (string) ($data['keyDisplay'] ?? ''),
            spaceId: isset($data['spaceId']) ? (string) $data['spaceId'] : null,
            createdViaApiKeyId: isset($data['createdViaApiKeyId']) ? (string) $data['createdViaApiKeyId'] : null,
        );
    }
}
