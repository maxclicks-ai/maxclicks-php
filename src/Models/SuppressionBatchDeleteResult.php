<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The result of a batch suppression removal: per-item outcomes and a summary. */
final class SuppressionBatchDeleteResult
{
    /**
     * @param list<SuppressionBatchDeleteResultItem> $results
     */
    public function __construct(
        public readonly array $results,
        public readonly int $removed,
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
                    $results[] = SuppressionBatchDeleteResultItem::fromArray($item);
                }
            }
        }

        /** @var array<string, mixed> $summary */
        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];

        return new self(
            results: $results,
            removed: (int) ($summary['removed'] ?? 0),
            failed: (int) ($summary['failed'] ?? 0),
        );
    }

    public function hasFailures(): bool
    {
        return $this->failed > 0;
    }
}
