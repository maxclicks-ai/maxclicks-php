<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A single consent audit-trail entry for a contact. */
final class AuditTrailEntry
{
    /**
     * @param list<string> $communicationTopicIds
     * @param mixed        $context
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $communicationChannel,
        public readonly array $communicationTopicIds,
        public readonly string $eventType,
        public readonly ?string $state,
        public readonly ?string $optInLevel,
        public readonly string $actorType,
        public readonly ?string $actorIdentifier,
        public readonly mixed $context,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $topicIds */
        $topicIds = is_array($data['communicationTopicIds'] ?? null)
            ? array_values(array_filter($data['communicationTopicIds'], 'is_string'))
            : [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            communicationChannel: (string) ($data['communicationChannel'] ?? 'email'),
            communicationTopicIds: $topicIds,
            eventType: (string) ($data['eventType'] ?? ''),
            state: isset($data['state']) ? (string) $data['state'] : null,
            optInLevel: isset($data['optInLevel']) ? (string) $data['optInLevel'] : null,
            actorType: (string) ($data['actorType'] ?? ''),
            actorIdentifier: isset($data['actorIdentifier']) ? (string) $data['actorIdentifier'] : null,
            context: $data['context'] ?? null,
        );
    }
}
