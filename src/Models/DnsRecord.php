<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A DNS record a domain must publish for email authentication. */
final class DnsRecord
{
    public function __construct(
        public readonly string $type,
        public readonly string $name,
        public readonly string $value,
        public readonly ?int $priority,
        public readonly string $status,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) ($data['type'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            value: (string) ($data['value'] ?? ''),
            priority: isset($data['priority']) ? (int) $data['priority'] : null,
            status: (string) ($data['status'] ?? ''),
        );
    }
}
