<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** A lifecycle event for a sent email. */
enum EmailEventType: string
{
    case Scheduled = 'scheduled';
    case SendingFailed = 'sending failed';
    case Sent = 'sent';
    case Rejected = 'rejected';
    case Unsubscribed = 'unsubscribed';
    case Bounced = 'bounced';
    case Complained = 'complained';
    case Delivered = 'delivered';
    case Opened = 'opened';
    case Clicked = 'clicked';
    case DeliveryDelayed = 'delivery delayed';
}
