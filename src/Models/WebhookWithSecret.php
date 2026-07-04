<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/**
 * A webhook plus its signing secret. Returned only by create and rotate-secret;
 * the secret is never included in list or get responses.
 */
final class WebhookWithSecret extends Webhook
{
    /**
     * @param list<string>         $emailEventTypes
     * @param array<string, mixed> $condition
     */
    public function __construct(
        string $id,
        string $createdAt,
        string $updatedAt,
        string $url,
        string $trigger,
        array $emailEventTypes,
        ?string $schemaId,
        array $condition,
        string $status,
        int $totalCalls,
        int $failedCalls,
        int $failedCallsInARow,
        ?string $lastCalledAt,
        ?string $lastCallErrorMessage,
        ?string $integrationVendorName,
        public readonly string $signatureVerificationSecret,
    ) {
        parent::__construct(
            $id,
            $createdAt,
            $updatedAt,
            $url,
            $trigger,
            $emailEventTypes,
            $schemaId,
            $condition,
            $status,
            $totalCalls,
            $failedCalls,
            $failedCallsInARow,
            $lastCalledAt,
            $lastCallErrorMessage,
            $integrationVendorName,
        );
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        $base = Webhook::fromArray($data);

        return new self(
            $base->id,
            $base->createdAt,
            $base->updatedAt,
            $base->url,
            $base->trigger,
            $base->emailEventTypes,
            $base->schemaId,
            $base->condition,
            $base->status,
            $base->totalCalls,
            $base->failedCalls,
            $base->failedCallsInARow,
            $base->lastCalledAt,
            $base->lastCallErrorMessage,
            $base->integrationVendorName,
            (string) ($data['signatureVerificationSecret'] ?? ''),
        );
    }
}
