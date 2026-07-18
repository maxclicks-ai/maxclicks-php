<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** An asynchronous record import job. */
final class Import
{
    /**
     * @param list<ImportFailureSample> $failureSamples
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $schemaId,
        public readonly string $schemaSlug,
        public readonly string $fileName,
        public readonly int $byteSize,
        public readonly string $status,
        public readonly ?string $failureReason,
        public readonly int $rowCount,
        public readonly int $successCount,
        public readonly int $failureCount,
        public readonly int $skippedFieldCount,
        public readonly array $failureSamples,
        public readonly ?string $failureLogUrl,
        public readonly ?string $startedAt,
        public readonly ?string $finishedAt,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $failureSamples = [];
        if (isset($data['failureSamples']) && is_array($data['failureSamples'])) {
            foreach ($data['failureSamples'] as $sample) {
                if (is_array($sample)) {
                    $failureSamples[] = ImportFailureSample::fromArray($sample);
                }
            }
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            schemaId: (string) ($data['schemaId'] ?? ''),
            schemaSlug: (string) ($data['schemaSlug'] ?? ''),
            fileName: (string) ($data['fileName'] ?? ''),
            byteSize: (int) ($data['byteSize'] ?? 0),
            status: (string) ($data['status'] ?? ''),
            failureReason: isset($data['failureReason']) ? (string) $data['failureReason'] : null,
            rowCount: (int) ($data['rowCount'] ?? 0),
            successCount: (int) ($data['successCount'] ?? 0),
            failureCount: (int) ($data['failureCount'] ?? 0),
            skippedFieldCount: (int) ($data['skippedFieldCount'] ?? 0),
            failureSamples: $failureSamples,
            failureLogUrl: isset($data['failureLogUrl']) ? (string) $data['failureLogUrl'] : null,
            startedAt: isset($data['startedAt']) ? (string) $data['startedAt'] : null,
            finishedAt: isset($data['finishedAt']) ? (string) $data['finishedAt'] : null,
        );
    }
}
