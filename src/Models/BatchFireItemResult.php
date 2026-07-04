<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The per-item outcome within a batch event fire. */
final class BatchFireItemResult
{
    /**
     * @param 'accepted'|'failed'|string $status
     * @param array{type?: ?string, code?: ?string, message?: string}|null $error
     */
    public function __construct(
        public readonly int $index,
        public readonly string $status,
        public readonly ?array $error,
    ) {
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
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
