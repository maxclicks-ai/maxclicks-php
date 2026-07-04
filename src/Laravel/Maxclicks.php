<?php

declare(strict_types=1);

namespace Maxclicks\Laravel;

use Illuminate\Support\Facades\Facade;
use Maxclicks\Maxclicks as MaxclicksClient;
use Maxclicks\Models\Me;
use Maxclicks\Resources\AttributesResource;
use Maxclicks\Resources\EmailsResource;
use Maxclicks\Resources\EventsResource;
use Maxclicks\Resources\FormsResource;
use Maxclicks\Resources\RecordsResource;
use Maxclicks\Resources\SchemasResource;
use Maxclicks\Resources\SuppressionsResource;
use Maxclicks\Resources\TemplatesResource;
use Maxclicks\Resources\WebhooksResource;
use Maxclicks\Resources\WorkflowsResource;

/**
 * The `Maxclicks` facade, resolving the shared {@see MaxclicksClient} singleton.
 *
 * @method static Me me()
 *
 * @property-read SchemasResource $schemas
 * @property-read AttributesResource $attributes
 * @property-read RecordsResource $records
 * @property-read SuppressionsResource $suppressions
 * @property-read EventsResource $events
 * @property-read TemplatesResource $templates
 * @property-read WebhooksResource $webhooks
 * @property-read WorkflowsResource $workflows
 * @property-read FormsResource $forms
 * @property-read EmailsResource $emails
 *
 * @see MaxclicksClient
 */
final class Maxclicks extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MaxclicksClient::class;
    }
}
