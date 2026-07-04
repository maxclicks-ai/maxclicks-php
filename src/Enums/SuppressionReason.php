<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The reason an identifier is suppressed via the Public API (admin key). */
enum SuppressionReason: string
{
    case Manual = 'manual';
    case Legal = 'legal';
}
