<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The result of a batch suppression create: per-item outcomes and a summary. */
final class SuppressionBatchCreateResult
{
    /**
     * @param list<SuppressionBatchCreateResultItem> $results
     */
    public function __construct(
        public readonly array $results,
        public readonly int $created,
        public readonly int $exists,
        public readonly int $failed,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $results = [];
        if (is_array($data['results'] ?? null)) {
            foreach ($data['results'] as $item) {
                if (is_array($item)) {
                    $results[] = SuppressionBatchCreateResultItem::fromArray($item);
                }
            }
        }

        /** @var array<string, mixed> $summary */
        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];

        return new self(
            results: $results,
            created: (int) ($summary['created'] ?? 0),
            exists: (int) ($summary['exists'] ?? 0),
            failed: (int) ($summary['failed'] ?? 0),
        );
    }

    public function hasFailures(): bool
    {
        return $this->failed > 0;
    }
}
