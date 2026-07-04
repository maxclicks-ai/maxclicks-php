<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** An outgoing webhook subscription. */
class Webhook
{
    /**
     * @param list<string>         $emailEventTypes
     * @param array<string, mixed> $condition
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $url,
        public readonly string $trigger,
        public readonly array $emailEventTypes,
        public readonly ?string $schemaId,
        public readonly array $condition,
        public readonly string $status,
        public readonly int $totalCalls,
        public readonly int $failedCalls,
        public readonly int $failedCallsInARow,
        public readonly ?string $lastCalledAt,
        public readonly ?string $lastCallErrorMessage,
        public readonly ?string $integrationVendorName,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $emailEventTypes */
        $emailEventTypes = is_array($data['emailEventTypes'] ?? null)
            ? array_values(array_filter($data['emailEventTypes'], 'is_string'))
            : [];
        /** @var array<string, mixed> $condition */
        $condition = is_array($data['condition'] ?? null) ? $data['condition'] : ['type' => 'none'];

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            url: (string) ($data['url'] ?? ''),
            trigger: (string) ($data['trigger'] ?? ''),
            emailEventTypes: $emailEventTypes,
            schemaId: isset($data['schemaId']) ? (string) $data['schemaId'] : null,
            condition: $condition,
            status: (string) ($data['status'] ?? ''),
            totalCalls: (int) ($data['totalCalls'] ?? 0),
            failedCalls: (int) ($data['failedCalls'] ?? 0),
            failedCallsInARow: (int) ($data['failedCallsInARow'] ?? 0),
            lastCalledAt: isset($data['lastCalledAt']) ? (string) $data['lastCalledAt'] : null,
            lastCallErrorMessage: isset($data['lastCallErrorMessage']) ? (string) $data['lastCallErrorMessage'] : null,
            integrationVendorName: isset($data['integrationVendorName']) ? (string) $data['integrationVendorName'] : null,
        );
    }
}
