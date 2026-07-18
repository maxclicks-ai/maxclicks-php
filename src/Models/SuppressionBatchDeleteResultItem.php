<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The per-item outcome within a batch suppression removal. */
final class SuppressionBatchDeleteResultItem
{
    /**
     * @param 'removed'|'failed'|string                                     $status
     * @param array{type?: ?string, code?: ?string, message?: string}|null  $error  Present when the item failed.
     */
    public function __construct(
        public readonly int $index,
        public readonly string $status,
        public readonly ?array $error,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array{type?: ?string, code?: ?string, message?: string}|null $error */
        $error = is_array($data['error'] ?? null) ? $data['error'] : null;

        return new self(
            index: (int) ($data['index'] ?? 0),
            status: (string) ($data['status'] ?? ''),
            error: $error,
        );
    }
}
