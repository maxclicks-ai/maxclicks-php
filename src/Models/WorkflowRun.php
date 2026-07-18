<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A single execution of a workflow version. */
final class WorkflowRun
{
    /**
     * @param list<WorkflowRunStepHistoryRecord> $stepHistory
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $versionId,
        public readonly string $status,
        public readonly ?string $failureReason,
        public readonly array $stepHistory,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $stepHistory = [];
        if (isset($data['stepHistory']) && is_array($data['stepHistory'])) {
            foreach ($data['stepHistory'] as $record) {
                if (is_array($record)) {
                    $stepHistory[] = WorkflowRunStepHistoryRecord::fromArray($record);
                }
            }
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            versionId: (string) ($data['versionId'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            failureReason: isset($data['failureReason']) ? (string) $data['failureReason'] : null,
            stepHistory: $stepHistory,
        );
    }
}
