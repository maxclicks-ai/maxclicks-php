<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/** Raised when the request never got a response (DNS, TCP, TLS, socket reset). */
class MaxclicksConnectionException extends MaxclicksException
{
}
