<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Record;
use Maxclicks\Models\Segment;
use Maxclicks\Models\SegmentCount;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage AI-generated contact segments. */
final class SegmentsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Lists the space's segments.
     *
     * @return Page<Segment>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/segments',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Segment => Segment::fromArray($item),
            $limit,
            $offset,
        );
    }

    /**
     * Creates a segment from natural-language requirements (an AI operation).
     *
     * @param array<string, mixed> $params name, contactSchema, requirements, description?
     */
    public function create(array $params): Segment
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/segments',
            body: $params,
        ));

        return Segment::fromArray($data);
    }

    /** Fetches a segment by id. */
    public function get(string $id): Segment
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/segments/' . rawurlencode($id),
        ));

        return Segment::fromArray($data);
    }

    /**
     * Updates a segment. Supplying `requirements` regenerates the condition (an AI operation).
     *
     * @param array<string, mixed> $params name?, description?, requirements?
     */
    public function update(string $id, array $params): Segment
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'PATCH',
            path: '/segments/' . rawurlencode($id),
            body: $params,
        ));

        return Segment::fromArray($data);
    }

    /** Deletes a segment. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/segments/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /** Returns the segment's current match count against the total contacts of its schema. */
    public function count(string $id): SegmentCount
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/segments/' . rawurlencode($id) . '/count',
        ));

        return SegmentCount::fromArray($data);
    }

    /**
     * Lists the contacts currently matching the segment. The API caps the page size at 100.
     *
     * @return Page<Record>
     */
    public function listContacts(string $id, ?int $limit = null, ?int $offset = null): Page
    {
        $path = '/segments/' . rawurlencode($id) . '/contacts';

        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: $path,
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Record => Record::fromArray($item),
            $limit,
            $offset,
        );
    }
}
