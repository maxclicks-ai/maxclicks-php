<?php

declare(strict_types=1);

namespace Maxclicks\Models;

use ArrayAccess;
use JsonSerializable;

/**
 * A previously-fired event. Events are flat: `id`, `schemaId`, `schemaSlug`,
 * `eventId`, `createdAt`, plus arbitrary custom payload keys. The full payload is
 * preserved and reachable through array access or {@see Event::get()}.
 *
 * @implements ArrayAccess<string, mixed>
 */
final class Event implements ArrayAccess, JsonSerializable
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

    /** The external deduplication key, if one was supplied when firing. */
    public function eventId(): ?string
    {
        return $this->stringOrNull('eventId');
    }

    public function createdAt(): ?string
    {
        return $this->stringOrNull('createdAt');
    }

    public function get(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    /** @return array<string, mixed> */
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
        throw new \LogicException('Maxclicks events are immutable.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Maxclicks events are immutable.');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->attributes;
    }
}
