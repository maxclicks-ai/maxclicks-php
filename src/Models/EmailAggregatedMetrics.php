<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** Aggregated email event counters for a broadcast. */
final class EmailAggregatedMetrics
{
    public function __construct(
        public readonly int $sent,
        public readonly int $delivered,
        public readonly int $bounced,
        public readonly int $deliveryDelays,
        public readonly int $rejected,
        public readonly int $failed,
        public readonly int $complained,
        public readonly int $unsubscribed,
        public readonly int $opens,
        public readonly int $uniqueOpens,
        public readonly int $clicks,
        public readonly int $uniqueClicks,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            sent: (int) ($data['sent'] ?? 0),
            delivered: (int) ($data['delivered'] ?? 0),
            bounced: (int) ($data['bounced'] ?? 0),
            deliveryDelays: (int) ($data['deliveryDelays'] ?? 0),
            rejected: (int) ($data['rejected'] ?? 0),
            failed: (int) ($data['failed'] ?? 0),
            complained: (int) ($data['complained'] ?? 0),
            unsubscribed: (int) ($data['unsubscribed'] ?? 0),
            opens: (int) ($data['opens'] ?? 0),
            uniqueOpens: (int) ($data['uniqueOpens'] ?? 0),
            clicks: (int) ($data['clicks'] ?? 0),
            uniqueClicks: (int) ($data['uniqueClicks'] ?? 0),
        );
    }
}
