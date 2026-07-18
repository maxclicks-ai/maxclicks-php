<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** A channel a contact can be communicated through. Currently only email. */
enum CommunicationChannel: string
{
    case Email = 'email';
}
