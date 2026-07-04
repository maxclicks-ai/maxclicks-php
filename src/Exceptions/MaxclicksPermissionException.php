<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/** 403 Forbidden: the key is valid but lacks permission (or the space is out of scope). */
class MaxclicksPermissionException extends MaxclicksApiException
{
}
