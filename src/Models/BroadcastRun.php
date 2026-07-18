<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A single broadcast send to one recipient. */
final class BroadcastRun
{
    /**
     * @param array<string, mixed>|null $email The sent email summary, or null if not yet sent.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $contactId,
        public readonly ?string $contactEmail,
        public readonly string $status,
        public readonly ?string $failureReason,
        public readonly ?array $email,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed>|null $email */
        $email = isset($data['email']) && is_array($data['email']) ? $data['email'] : null;

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            contactId: (string) ($data['contactId'] ?? ''),
            contactEmail: isset($data['contactEmail']) ? (string) $data['contactEmail'] : null,
            status: (string) ($data['status'] ?? ''),
            failureReason: isset($data['failureReason']) ? (string) $data['failureReason'] : null,
            email: $email,
        );
    }
}
