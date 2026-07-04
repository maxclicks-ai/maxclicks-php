<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/** Raised when a request exceeds the configured timeout or is aborted. */
class MaxclicksTimeoutException extends MaxclicksConnectionException
{
}
