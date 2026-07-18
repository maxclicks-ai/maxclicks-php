<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A broadcast's per-channel metrics. `email` is null when the broadcast has no content yet. */
final class BroadcastMetrics
{
    public function __construct(
        public readonly ?EmailAggregatedMetrics $email,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $email = isset($data['email']) && is_array($data['email'])
            ? EmailAggregatedMetrics::fromArray($data['email'])
            : null;

        return new self(email: $email);
    }
}
