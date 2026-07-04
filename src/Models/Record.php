<?php

declare(strict_types=1);

namespace Maxclicks\Models;

use ArrayAccess;
use JsonSerializable;

/**
 * A contact or object record. Records are flat: base fields and custom attribute
 * values live side by side at the top level. Because custom attributes are
 * arbitrary, the full payload is preserved and reachable through array access
 * (`$record['myAttribute']`) or {@see Record::get()}. Typed accessors are
 * provided for the well-known base fields.
 *
 * @implements ArrayAccess<string, mixed>
 */
final class Record implements ArrayAccess, JsonSerializable
{
    /** @param array<string, mixed> $attributes */
    public function __construct(private readonly array $attributes)
    {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function id(): string
    {
        return (string) ($this->attributes['id'] ?? '');
    }

    public function schemaId(): ?string
    {
        return $this->stringOrNull('schemaId');
    }

    public function schemaSlug(): ?string
    {
        return $this->stringOrNull('schemaSlug');
    }

    /** Contact only: how the contact entered the platform. */
    public function source(): ?string
    {
        return $this->stringOrNull('source');
    }

    public function email(): ?string
    {
        return $this->stringOrNull('email');
    }

    public function phone(): ?string
    {
        return $this->stringOrNull('phone');
    }

    public function fullName(): ?string
    {
        return $this->stringOrNull('fullName');
    }

    public function firstName(): ?string
    {
        return $this->stringOrNull('firstName');
    }

    public function lastName(): ?string
    {
        return $this->stringOrNull('lastName');
    }

    public function userId(): ?string
    {
        return $this->stringOrNull('userId');
    }

    /** Object only: the external system identifier. */
    public function externalId(): ?string
    {
        return $this->stringOrNull('externalId');
    }

    public function notes(): ?string
    {
        return $this->stringOrNull('notes');
    }

    /** @return list<string> */
    public function tags(): array
    {
        $tags = $this->attributes['tags'] ?? [];

        return is_array($tags) ? array_values(array_filter($tags, 'is_string')) : [];
    }

    /** @return list<string> */
    public function subscriptions(): array
    {
        $subscriptions = $this->attributes['subscriptions'] ?? [];

        return is_array($subscriptions) ? array_values(array_filter($subscriptions, 'is_string')) : [];
    }

    public function createdAt(): ?string
    {
        return $this->stringOrNull('createdAt');
    }

    public function updatedAt(): ?string
    {
        return $this->stringOrNull('updatedAt');
    }

    /** Reads any field (base or custom) by key, returning null when absent. */
    public function get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    /** @return array<string, mixed> The full underlying payload. */
    public function toArray(): array
    {
        return $this->attributes;
    }

    private function stringOrNull(string $key): ?string
    {
        $value = $this->attributes[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists((string) $offset, $this->attributes);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->attributes[(string) $offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('Maxclicks records are immutable.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Maxclicks records are immutable.');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->attributes;
    }
}
