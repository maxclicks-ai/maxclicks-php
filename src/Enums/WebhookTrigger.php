<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** What causes a webhook to fire. */
enum WebhookTrigger: string
{
    case ContactUpserted = 'contact upserted';
    case ContactDeleted = 'contact deleted';
    case ObjectUpserted = 'object upserted';
    case ObjectDeleted = 'object deleted';
    case EventFired = 'event fired';
    case EmailEvent = 'email event';
}
