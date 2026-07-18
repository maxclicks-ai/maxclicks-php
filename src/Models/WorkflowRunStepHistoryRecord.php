<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** One entry in a workflow run's step history. */
final class WorkflowRunStepHistoryRecord
{
    public function __construct(
        public readonly string $stepId,
        public readonly ?string $stepLabel,
        public readonly ?string $slotKey,
        public readonly string $enteredAt,
        public readonly string $leftAt,
        public readonly ?string $failureReason,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            stepId: (string) ($data['stepId'] ?? ''),
            stepLabel: isset($data['stepLabel']) ? (string) $data['stepLabel'] : null,
            slotKey: isset($data['slotKey']) ? (string) $data['slotKey'] : null,
            enteredAt: (string) ($data['enteredAt'] ?? ''),
            leftAt: (string) ($data['leftAt'] ?? ''),
            failureReason: isset($data['failureReason']) ? (string) $data['failureReason'] : null,
        );
    }
}
