<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** A stored email template. */
final class Template
{
    /**
     * @param array{subject: ?string, body: ?string}|null $content                    Rendered content, or null.
     * @param array<string, mixed>|null                    $from                       Sender configuration, or null.
     * @param list<string>                                 $recipientDataPath          Path to the recipient in the data.
     * @param list<array<string, mixed>>                   $expectedDataRepresentation The expected data shape.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly bool $transactional,
        public readonly ?string $contentFormat,
        public readonly ?string $contentEditor,
        public readonly ?array $content,
        public readonly ?array $from,
        public readonly array $recipientDataPath,
        public readonly array $expectedDataRepresentation,
        public readonly ?string $communicationTopicId,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array{subject: ?string, body: ?string}|null $content */
        $content = isset($data['content']) && is_array($data['content']) ? $data['content'] : null;
        /** @var array<string, mixed>|null $from */
        $from = isset($data['from']) && is_array($data['from']) ? $data['from'] : null;

        $recipientDataPath = [];
        if (isset($data['recipientDataPath']) && is_array($data['recipientDataPath'])) {
            $recipientDataPath = array_values(array_filter($data['recipientDataPath'], 'is_string'));
        }

        $expectedDataRepresentation = [];
        if (isset($data['expectedDataRepresentation']) && is_array($data['expectedDataRepresentation'])) {
            foreach ($data['expectedDataRepresentation'] as $property) {
                if (is_array($property)) {
                    $expectedDataRepresentation[] = $property;
                }
            }
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            createdAt: (string) ($data['createdAt'] ?? ''),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            name: isset($data['name']) ? (string) $data['name'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            transactional: (bool) ($data['transactional'] ?? false),
            contentFormat: isset($data['contentFormat']) ? (string) $data['contentFormat'] : null,
            contentEditor: isset($data['contentEditor']) ? (string) $data['contentEditor'] : null,
            content: $content,
            from: $from,
            recipientDataPath: $recipientDataPath,
            expectedDataRepresentation: $expectedDataRepresentation,
            communicationTopicId: isset($data['communicationTopicId']) ? (string) $data['communicationTopicId'] : null,
        );
    }
}
