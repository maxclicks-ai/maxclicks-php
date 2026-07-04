<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/**
 * The result of a batch event fire. Note that the API returns HTTP 422 when the
 * batch has failures, which the SDK treats as a normal business result (not an
 * error) and parses into this object.
 */
final class BatchFireResult
{
    /**
     * @param list<BatchFireItemResult> $results
     */
    public function __construct(
        public readonly array $results,
        public readonly int $accepted,
        public readonly int $failed,
        public readonly ?int $failedIndex,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $results = [];
        if (is_array($data['results'] ?? null)) {
            foreach ($data['results'] as $item) {
                if (is_array($item)) {
                    $results[] = BatchFireItemResult::fromArray($item);
                }
            }
        }

        /** @var array<string, mixed> $summary */
        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];

        return new self(
            results: $results,
            accepted: (int) ($summary['accepted'] ?? 0),
            failed: (int) ($summary['failed'] ?? 0),
            failedIndex: isset($data['failedIndex']) ? (int) $data['failedIndex'] : null,
        );
    }

    public function hasFailures(): bool
    {
        return $this->failed > 0;
    }
}
