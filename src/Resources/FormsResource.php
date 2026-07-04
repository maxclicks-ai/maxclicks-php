<?php

declare(strict_types=1);

namespace Maxclicks\Resources;

use Maxclicks\Http\HttpClient;
use Maxclicks\Http\Request;
use Maxclicks\Models\FormSubmissionResult;
use Maxclicks\Models\RedirectResult;

/** Submit public forms and confirm double opt-ins. These endpoints are unauthenticated. */
final class FormsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Submits a public form. Returns the created contact id, or a pending double
     * opt-in status when the form requires confirmation.
     *
     * @param array<string, mixed> $submission Wrapped submission: { contact, emailMarketingConsent?, captchaToken? }.
     */
    public function submit(string $formId, array $submission): FormSubmissionResult
    {
        /** @var array<string, mixed> $data */
        $data = $this->http->request(new Request(
            method: 'POST',
            path: '/forms/' . rawurlencode($formId) . '/submit',
            body: $submission,
            auth: false,
        ));

        return FormSubmissionResult::fromArray($data);
    }

    /**
     * Redeems a double opt-in confirmation token, following the redirect to its
     * landing page.
     */
    public function confirmDoubleOptIn(string $formId, string $token): RedirectResult
    {
        return $this->http->requestRedirect(new Request(
            method: 'GET',
            path: '/forms/' . rawurlencode($formId) . '/confirm/' . rawurlencode($token),
            auth: false,
            acceptStatuses: [301, 302, 303, 307, 308],
        ));
    }
}
