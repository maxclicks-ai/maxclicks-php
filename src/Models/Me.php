<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/** The identity of the calling API key: the key, its owner, the bound space, and the caller's role. */
final class Me
{
    /**
     * @param array{id: string, name: ?string, keyDisplay: string, createdAt: string} $apiKey
     * @param array{id: string, email: string, name: ?string}                          $user
     * @param array{id: string, slug: string, name: string}|null                       $space
     * @param array{name: string, label: string, description: string}|null             $role
     */
    public function __construct(
        public readonly array $apiKey,
        public readonly array $user,
        public readonly ?array $space,
        public readonly ?array $role,
    ) {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        /** @var array{id: string, name: ?string, keyDisplay: string, createdAt: string} $apiKey */
        $apiKey = is_array($data['apiKey'] ?? null) ? $data['apiKey'] : [];
        /** @var array{id: string, email: string, name: ?string} $user */
        $user = is_array($data['user'] ?? null) ? $data['user'] : [];
        /** @var array{id: string, slug: string, name: string}|null $space */
        $space = is_array($data['space'] ?? null) ? $data['space'] : null;
        /** @var array{name: string, label: string, description: string}|null $role */
        $role = is_array($data['role'] ?? null) ? $data['role'] : null;

        return new self($apiKey, $user, $space, $role);
    }
}
