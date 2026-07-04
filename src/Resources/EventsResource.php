<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use BackedEnum;
use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\BatchFireResult;
use Maxclicks\Models\Event;
use Maxclicks\Models\FireResult;
use Maxclicks\Support\Coerce;

/** Fire trigger events and read them back. */
final class EventsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Fires a single event of the given event schema.
     *
     * @param array<string, mixed> $input Flat input: eventId?, occurredAt?, and custom keys.
     */
    public function fire(string $schema, array $input): FireResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/events/' . rawurlencode($schema),
            body: $input,
        ));

        return FireResult::fromArray($data);
    }

    /**
     * Fires up to 500 events of one schema. Returns per-item results and a summary.
     *
     * The API responds with HTTP 422 when the batch contains failures; this is a
     * normal business result and is parsed rather than thrown.
     *
     * @param list<array<string, mixed>> $events
     * @param BackedEnum|string|null     $onError `continue` (default) or `abort`.
     */
    public function fireBatch(string $schema, array $events, BackedEnum|string|null $onError = null): BatchFireResult
    {
        $body = ['events' => array_values($events)];
        $onErrorValue = Coerce::stringOrNull($onError);
        if ($onErrorValue !== null) {
            $body['onError'] = $onErrorValue;
        }

        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/events/' . rawurlencode($schema) . '/batch',
            body: $body,
            acceptStatuses: [422],
        ));

        return BatchFireResult::fromArray($data);
    }

    /** Fetches one previously-fired event by its platform id. */
    public function get(string $id): Event
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/events/' . rawurlencode($id),
        ));

        return Event::fromArray($data);
    }
}
