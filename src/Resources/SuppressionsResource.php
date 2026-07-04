<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use BackedEnum;
use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\Suppression;
use Maxclicks\Support\Coerce;

/** Manage the space's email suppression (do-not-contact) list. Requires an admin key. */
final class SuppressionsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Suppresses an email identifier for the space.
     *
     * @param string                 $identifier The email address to suppress.
     * @param BackedEnum|string      $reason     `manual` or `legal`.
     */
    public function create(string $identifier, BackedEnum|string $reason, ?string $notes = null): Suppression
    {
        $body = [
            'identifier' => $identifier,
            'reason' => Coerce::stringOrNull($reason),
        ];
        if ($notes !== null) {
            $body['notes'] = $notes;
        }

        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/contacts/suppressions',
            body: $body,
        ));

        return Suppression::fromArray($data);
    }

    /** Removes a suppression by id, re-allowing communication to that identifier. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/contacts/suppressions/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }
}
