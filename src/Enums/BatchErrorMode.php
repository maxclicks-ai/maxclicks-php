<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** How a batch event fire handles an invalid item. */
enum BatchErrorMode: string
{
    case Continue = 'continue';
    case Abort = 'abort';
}
