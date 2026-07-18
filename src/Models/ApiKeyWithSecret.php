<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/**
 * An API key plus its plaintext secret. Returned only by create; the secret is
 * shown once and never included in list responses.
 */
final class ApiKeyWithSecret extends ApiKey
{
    public function __construct(
        string $id,
        string $createdAt,
        ?string $name,
        string $keyDisplay,
        ?string $spaceId,
        ?string $createdViaApiKeyId,
        public readonly string $key,
    ) {
        parent::__construct(
            $id,
            $createdAt,
            $name,
            $keyDisplay,
            $spaceId,
            $createdViaApiKeyId,
        );
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $base = ApiKey::fromArray($data);

        return new self(
            $base->id,
            $base->createdAt,
            $base->name,
            $base->keyDisplay,
            $base->spaceId,
            $base->createdViaApiKeyId,
            (string) ($data['key'] ?? ''),
        );
    }
}
