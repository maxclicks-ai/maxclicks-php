<?php

declare(strict_types=1);

namespace Maxclicks\Enums;

/** The delivery state of a webhook. `CircuitBreaker` is set by the platform and not settable via the API. */
enum WebhookStatus: string
{
    case Live = 'live';
    case Paused = 'paused';
    case CircuitBreaker = 'circuit breaker';
}
