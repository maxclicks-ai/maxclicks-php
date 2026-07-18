<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A saved sender profile (a local part bound to a verified domain). */
final class Sender
{
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $code,
        public readonly string $domainId,
        public readonly string $email,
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
            code: (string) ($data['code'] ?? ''),
            domainId: (string) ($data['domainId'] ?? ''),
            email: (string) ($data['email'] ?? ''),
        );
    }
}
