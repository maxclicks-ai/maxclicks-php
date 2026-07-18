<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The scheduling state of a broadcast. */
enum BroadcastSchedulingStatus: string
{
    case None = 'none';
    case Draft = 'draft';
    case SendNow = 'send now';
    case SendAt = 'send at';
}
