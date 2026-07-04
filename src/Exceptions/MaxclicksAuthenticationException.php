<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/** 401 Unauthorized: the API key is missing or invalid. */
class MaxclicksAuthenticationException extends MaxclicksApiException
{
}
