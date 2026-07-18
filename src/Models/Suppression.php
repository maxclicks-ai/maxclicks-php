<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A do-not-contact suppression on an email identifier. */
final class Suppression
{
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $communicationChannel,
        public readonly string $reason,
        public readonly ?string $notes,
        public readonly string $scope,
        public readonly string $identifierHash,
        public readonly ?int $affectedContactCount,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            communicationChannel: (string) ($data['communicationChannel'] ?? 'email'),
            reason: (string) ($data['reason'] ?? ''),
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            scope: (string) ($data['scope'] ?? ''),
            identifierHash: (string) ($data['identifierHash'] ?? ''),
            affectedContactCount: isset($data['affectedContactCount']) ? (int) $data['affectedContactCount'] : null,
        );
    }
}
