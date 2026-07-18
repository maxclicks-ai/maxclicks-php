<?php

declare(strict_types=1);

namespace Maxclicks;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\Me;
use Maxclicks\Resources\ApiKeysResource;
use Maxclicks\Resources\AttributesResource;
use Maxclicks\Resources\BroadcastsResource;
use Maxclicks\Resources\DomainsResource;
use Maxclicks\Resources\EmailsResource;
use Maxclicks\Resources\EventsResource;
use Maxclicks\Resources\FormsResource;
use Maxclicks\Resources\ImportsResource;
use Maxclicks\Resources\RecordsResource;
use Maxclicks\Resources\SchemasResource;
use Maxclicks\Resources\SegmentsResource;
use Maxclicks\Resources\SendersResource;
use Maxclicks\Resources\SuppressionsResource;
use Maxclicks\Resources\TemplatesResource;
use Maxclicks\Resources\TopicsResource;
use Maxclicks\Resources\WebhooksResource;
use Maxclicks\Resources\WorkflowsResource;

/**
 * The maxclicks Public API v1 client.
 *
 * ```php
 * use Maxclicks\Maxclicks;
 *
 * $mc = new Maxclicks('sk_live_...');
 * $me = $mc->me();
 * $contact = $mc->records->upsert('students', ['email' => 'a@b.com', 'firstName' => 'Ada']);
 * foreach ($mc->records->list('students') as $record) {
 *     echo $record->id();
 * }
 * ```
 */
final class Maxclicks
{
    /** Read and manage the space's schemas. */
    public readonly SchemasResource $schemas;
    /** Read and create a schema's attributes. */
    public readonly AttributesResource $attributes;
    /** Contact and object record CRUD. */
    public readonly RecordsResource $records;
    /** Bulk-import records from a file. */
    public readonly ImportsResource $imports;
    /** Email suppression list management (admin key). */
    public readonly SuppressionsResource $suppressions;
    /** Fire and read trigger events. */
    public readonly EventsResource $events;
    /** Manage sending domains (admin key). */
    public readonly DomainsResource $domains;
    /** Manage saved sender profiles. */
    public readonly SendersResource $senders;
    /** Manage communication topics. */
    public readonly TopicsResource $topics;
    /** Manage AI-generated contact segments. */
    public readonly SegmentsResource $segments;
    /** Create, schedule, and send broadcasts. */
    public readonly BroadcastsResource $broadcasts;
    /** Author and send stored templates. */
    public readonly TemplatesResource $templates;
    /** Manage outgoing webhooks. */
    public readonly WebhooksResource $webhooks;
    /** Manage and trigger workflows. */
    public readonly WorkflowsResource $workflows;
    /** Manage the space's API keys (admin key). */
    public readonly ApiKeysResource $apiKeys;
    /** Public form submission and double opt-in confirmation. */
    public readonly FormsResource $forms;
    /** Email recipient actions (one-click unsubscribe). */
    public readonly EmailsResource $emails;

    public readonly Config $config;

    private readonly HttpClient $http;

    /**
     * @param Config|array<string, mixed>|string|null $options A {@see Config}, an options array, a bare API key
     *                                                          string, or null to read `MAXCLICKS_API_KEY` from the
     *                                                          environment.
     */
    public function __construct(Config|array|string|null $options = null)
    {
        $this->config = $options instanceof Config ? $options : Config::fromOptions($options ?? []);
        $this->http = new HttpClient($this->config);

        $this->schemas = new SchemasResource($this->http);
        $this->attributes = new AttributesResource($this->http);
        $this->records = new RecordsResource($this->http);
        $this->imports = new ImportsResource($this->http);
        $this->suppressions = new SuppressionsResource($this->http);
        $this->events = new EventsResource($this->http);
        $this->domains = new DomainsResource($this->http);
        $this->senders = new SendersResource($this->http);
        $this->topics = new TopicsResource($this->http);
        $this->segments = new SegmentsResource($this->http);
        $this->broadcasts = new BroadcastsResource($this->http);
        $this->templates = new TemplatesResource($this->http);
        $this->webhooks = new WebhooksResource($this->http);
        $this->workflows = new WorkflowsResource($this->http);
        $this->apiKeys = new ApiKeysResource($this->http);
        $this->forms = new FormsResource($this->http);
        $this->emails = new EmailsResource($this->http);
    }

    /** Identifies the calling API key: the key, its owner, the bound space, and the caller's role. */
    public function me(): Me
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(method: 'GET', path: '/me'));

        return Me::fromArray($data);
    }
}
