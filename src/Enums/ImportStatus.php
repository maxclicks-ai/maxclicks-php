<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The lifecycle status of a record import. */
enum ImportStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Partial = 'partial';
    case Failed = 'failed';
    case Canceled = 'canceled';
}
