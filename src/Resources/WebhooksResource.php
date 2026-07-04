<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Deleted;
use Maxclicks\Models\RotatedWebhookSecret;
use Maxclicks\Models\Webhook;
use Maxclicks\Models\WebhookWithSecret;
use Maxclicks\Pagination\Page;
use Maxclicks\Pagination\Paginator;

/** Manage outgoing webhooks. */
final class WebhooksResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Creates a webhook. The response includes the signing secret, shown only here and on rotate.
     *
     * @param array<string, mixed> $params url, trigger, emailEventTypes?, schemaId?, condition?
     */
    public function create(array $params): WebhookWithSecret
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/webhooks',
            body: $params,
        ));

        return WebhookWithSecret::fromArray($data);
    }

    /**
     * Lists the space's webhooks, newest first.
     *
     * @return Page<Webhook>
     */
    public function list(?int $limit = null, ?int $offset = null): Page
    {
        return Paginator::fetch(
            $this->http,
            static fn (int $pageLimit, int $pageOffset): Request => new Request(
                method: 'GET',
                path: '/webhooks',
                query: ['limit' => $pageLimit, 'offset' => $pageOffset],
            ),
            static fn (array $item): Webhook => Webhook::fromArray($item),
            $limit,
            $offset,
        );
    }

    /** Fetches a webhook by id. */
    public function get(string $id): Webhook
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'GET',
            path: '/webhooks/' . rawurlencode($id),
        ));

        return Webhook::fromArray($data);
    }

    /**
     * Updates a webhook's url, email event types, condition, and/or status.
     *
     * @param array<string, mixed> $params url?, emailEventTypes?, condition?, status?
     */
    public function update(string $id, array $params): Webhook
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'PATCH',
            path: '/webhooks/' . rawurlencode($id),
            body: $params,
        ));

        return Webhook::fromArray($data);
    }

    /** Permanently deletes a webhook. */
    public function delete(string $id): Deleted
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'DELETE',
            path: '/webhooks/' . rawurlencode($id),
        ));

        return Deleted::fromArray($data);
    }

    /** Rotates the webhook's signing secret and returns the new value. */
    public function rotateSecret(string $id): RotatedWebhookSecret
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/webhooks/' . rawurlencode($id) . '/rotate-secret',
        ));

        return RotatedWebhookSecret::fromArray($data);
    }
}
