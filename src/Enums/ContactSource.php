<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** How a contact record entered the platform. */
enum ContactSource: string
{
    case Import = 'import';
    case Api = 'api';
    case Form = 'form';
    case Manual = 'manual';
    case Workflow = 'workflow';
    case Integration = 'integration';
}
