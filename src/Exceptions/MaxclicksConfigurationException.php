<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/**
 * Raised for programmer or configuration errors detected before any request is
 * sent (for example, calling an authenticated endpoint with no API key).
 */
class MaxclicksConfigurationException extends MaxclicksException
{
}
