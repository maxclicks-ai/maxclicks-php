<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The AI-generated custom-filter audience and its live match count. */
final class BroadcastAudienceGenerateResult
{
    /**
     * @param array<string, mixed> $audience The generated custom-filter audience.
     */
    public function __construct(
        public readonly array $audience,
        public readonly int $matchingCount,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $audience */
        $audience = isset($data['audience']) && is_array($data['audience']) ? $data['audience'] : [];

        return new self(
            audience: $audience,
            matchingCount: (int) ($data['matchingCount'] ?? 0),
        );
    }
}
