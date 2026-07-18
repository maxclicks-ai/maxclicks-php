<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A sending domain registered in the space. */
final class Domain
{
    /**
     * @param list<DnsRecord>|null $records The DNS records to publish, or null on list responses (call get for them).
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $name,
        public readonly string $customReturnPath,
        public readonly bool $verificationStarted,
        public readonly bool $verifiedForSending,
        public readonly ?array $records,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $records = null;
        if (isset($data['records']) && is_array($data['records'])) {
            $records = [];
            foreach ($data['records'] as $record) {
                if (is_array($record)) {
                    $records[] = DnsRecord::fromArray($record);
                }
            }
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            customReturnPath: (string) ($data['customReturnPath'] ?? ''),
            verificationStarted: (bool) ($data['verificationStarted'] ?? false),
            verifiedForSending: (bool) ($data['verifiedForSending'] ?? false),
            records: $records,
        );
    }
}
