<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/** 409 Conflict: the write conflicts with an existing resource (for example an identifier clash). */
class MaxclicksConflictException extends MaxclicksApiException
{
}
