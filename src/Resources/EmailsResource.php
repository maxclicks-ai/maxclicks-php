<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\RedirectResult;

/** Email recipient actions. These endpoints are unauthenticated. */
final class EmailsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Performs an RFC 8058 one-click unsubscribe for a sent email, following the
     * redirect to its landing page.
     */
    public function unsubscribeOneClick(string $emailId): RedirectResult
    {
        return $this->http->requestRedirect(new Request(
            method: 'POST',
            path: '/emails/' . rawurlencode($emailId) . '/unsubscribe',
            formBody: ['List-Unsubscribe' => 'One-Click'],
            auth: false,
            acceptStatuses: [301, 302, 303, 307, 308],
        ));
    }
}
