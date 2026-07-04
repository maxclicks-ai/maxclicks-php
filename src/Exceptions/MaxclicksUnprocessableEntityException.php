<?php

declare(strict_types=1);

namespace Maxclicks\Exceptions;

/** 422 Unprocessable Entity: a batch aborted on the first invalid item. */
class MaxclicksUnprocessableEntityException extends MaxclicksApiException
{
}
