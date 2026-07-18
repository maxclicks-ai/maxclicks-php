<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The send status of a single broadcast run (one recipient). */
enum BroadcastRunStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';
    case Pending = 'pending';
}
