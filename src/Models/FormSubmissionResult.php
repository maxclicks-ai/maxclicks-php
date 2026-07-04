<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/**
 * The outcome of a public form submission: either a created contact id, or a
 * `verification_pending` status when the form requires double opt-in.
 */
final class FormSubmissionResult
{
    public function __construct(
        public readonly ?string $contactId,
        public readonly ?string $status,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            contactId: isset($data['contactId']) ? (string) $data['contactId'] : null,
            status: isset($data['status']) ? (string) $data['status'] : null,
        );
    }

    /** Whether the submission is awaiting double opt-in confirmation. */
    public function isVerificationPending(): bool
    {
        return $this->status === 'verification_pending';
    }
}
