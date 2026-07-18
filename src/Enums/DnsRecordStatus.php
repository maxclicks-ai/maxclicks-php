<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The verification status of a domain DNS record. */
enum DnsRecordStatus: string
{
    case NotStarted = 'not started';
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
    case TemporaryFailure = 'temporary failure';
}
