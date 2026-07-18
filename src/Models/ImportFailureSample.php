<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A sample of a single failed row from an import. */
final class ImportFailureSample
{
    public function __construct(
        public readonly int $rowNumber,
        public readonly ?string $identifier,
        public readonly string $reason,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            rowNumber: (int) ($data['rowNumber'] ?? 0),
            identifier: isset($data['identifier']) ? (string) $data['identifier'] : null,
            reason: (string) ($data['reason'] ?? ''),
        );
    }
}
