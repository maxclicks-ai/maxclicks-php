<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The result of rotating a webhook's signing secret. */
final class RotatedWebhookSecret
{
    public function __construct(
        public readonly string $id,
        public readonly string $signatureVerificationSecret,
        public readonly string $updatedAt,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            signatureVerificationSecret: (string) ($data['signatureVerificationSecret'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
        );
    }
}
