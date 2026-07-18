<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use BackedEnum;
use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\BatchFireResult;
use Maxclicks\Models\Event;
use Maxclicks\Models\FireResult;
use Maxclicks\Pagination\CursorPage;
use Maxclicks\Pagination\CursorPaginator;
use Maxclicks\Support\Coerce;

/** Fire trigger events and read them back. */
final class EventsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists events of one event schema over a time range, newest first. Uses cursor
     * pagination: iterate the returned {@see CursorPage} to walk every event. A time
     * range wider than 90 days is clamped with a warning.
     *
     * @param string      $schema The event schema id or slug (required).
     * @param string|null $from   ISO 8601 start; defaults to 7 days before `to`.
     * @param string|null $to     ISO 8601 end; defaults to now.
     * @param string|null $cursor An opaque cursor from a prior page's `nextCursor`.
     * @return CursorPage<Event>
     */
    public function list(
        string $schema,
        ?string $from = null,
        ?string $to = null,
        ?string $cursor = null,
        ?int $limit = null,
    ): CursorPage {
        return CursorPaginator::fetch(
            $this->http,
            static fn (?string $pageCursor): Request => new Request(
                method: 'GET',
                path: '/events',
                query: [
                    'schema' => $schema,
                    'from' => $from,
                    'to' => $to,
                    'cursor' => $pageCursor,
                    'limit' => $limit,
                ],
            ),
            static fn (array $item): Event => Event::fromArray($item),
            $cursor,
        );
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
