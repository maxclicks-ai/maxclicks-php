<?php

declare(strict_types=1);

namespace Maxclicks\Models;

/**
 * The outcome of a browser-redirect endpoint.
 *
 * `redirectUrl` is the `Location` the endpoint pointed at. It is null when the
 * injected PSR-18 client transparently followed the redirect (in which case
 * `status` is the final 2xx status rather than the 3xx).
 */
final class RedirectResult
{
    public function __construct(
        public readonly int $status,
        public readonly ?string $redirectUrl,
    ) {
    }
}
