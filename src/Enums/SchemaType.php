<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The kind of business record a schema describes. */
enum SchemaType: string
{
    case Contact = 'contact';
    case Object = 'object';
    case Event = 'event';
}
