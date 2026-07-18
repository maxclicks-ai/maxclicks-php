<?php

declare(strict_types=1);

namespace Maxclicks\Http;

use Maxclicks\Exceptions\MaxclicksApiException;
use Maxclicks\Exceptions\MaxclicksAuthenticationException;
use Maxclicks\Exceptions\MaxclicksBadRequestException;
use Maxclicks\Exceptions\MaxclicksConflictException;
use Maxclicks\Exceptions\MaxclicksNotFoundException;
use Maxclicks\Exceptions\MaxclicksPermissionException;
use Maxclicks\Exceptions\MaxclicksRateLimitException;
use Maxclicks\Exceptions\MaxclicksServerException;
use Maxclicks\Exceptions\MaxclicksUnprocessableEntityException;

/** Builds the right typed exception from an HTTP error response. */
final class ErrorFactory
{
    private const DEFAULT_MESSAGE_BY_STATUS = [
        400 => 'Bad request.',
        401 => 'Unauthorized.',
        403 => 'Forbidden.',
        404 => 'Not found.',
        409 => 'Conflict.',
        422 => 'Unprocessable entity.',
        429 => 'Rate limit exceeded, please try again later.',
        500 => 'Internal server error.',
    ];

    /**
     * @param array<string, string> $headers Lower-cased response headers.
     * @param mixed                 $body    Decoded response body (array, string, or null).
     */
    public static function fromResponse(int $status, mixed $body, array $headers, float $nowSeconds): MaxclicksApiException
    {
        $error = self::extractError($body);
        $message = $error['message'] ?? self::defaultMessage($status);
        $code = $error['code'] ?? null;
        $type = $error['type'] ?? null;
        $issues = $error['issues'] ?? null;

        return match (true) {
            $status === 400 => new MaxclicksBadRequestException($message, $status, $code, $type, $headers, $body, $issues),
            $status === 401 => new MaxclicksAuthenticationException($message, $status, $code, $type, $headers, $body, $issues),
            $status === 403 => new MaxclicksPermissionException($message, $status, $code, $type, $headers, $body, $issues),
            $status === 404 => new MaxclicksNotFoundException($message, $status, $code, $type, $headers, $body, $issues),
            $status === 409 => new MaxclicksConflictException($message, $status, $code, $type, $headers, $body, $issues),
            $status === 422 => new MaxclicksUnprocessableEntityException($message, $status, $code, $type, $headers, $body, $issues),
            $status === 429 => new MaxclicksRateLimitException(
                $message,
                $status,
                $code,
                $type,
                $headers,
                $body,
                Retry::parseRetryAfterSeconds($headers['retry-after'] ?? null, $nowSeconds),
                $issues,
            ),
            $status >= 500 => new MaxclicksServerException($message, $status, $code, $type, $headers, $body, $issues),
            default => new MaxclicksApiException($message, $status, $code, $type, $headers, $body, $issues),
        };
    }

    /**
     * Extracts the Stripe-shaped `{ type, code, message, issues? }` from a response body.
     * The body is normally `{ error: {...} }` JSON; some endpoints (workflows.trigger)
     * return a plain-text error, which is wrapped here into the same shape.
     *
     * @return array{type: ?string, code: ?string, message: string, issues: list<string>|null}|array{}
     */
    private static function extractError(mixed $body): array
    {
        if (is_string($body)) {
            $message = trim($body);
            if ($message === '') {
                return [];
            }

            return ['type' => 'invalid_request_error', 'code' => null, 'message' => $message, 'issues' => null];
        }

        if (is_array($body) && isset($body['error']) && is_array($body['error'])) {
            $error = $body['error'];
            $message = $error['message'] ?? null;
            if (is_string($message)) {
                return [
                    'type' => isset($error['type']) && is_string($error['type']) ? $error['type'] : 'api_error',
                    'code' => isset($error['code']) && is_string($error['code']) ? $error['code'] : null,
                    'message' => $message,
                    'issues' => self::extractIssues($error),
                ];
            }
        }

        return [];
    }

    /**
     * @param array<array-key, mixed> $error
     * @return list<string>|null
     */
    private static function extractIssues(array $error): ?array
    {
        if (!isset($error['issues']) || !is_array($error['issues'])) {
            return null;
        }

        $issues = array_values(array_filter($error['issues'], 'is_string'));

        return $issues !== [] ? $issues : null;
    }

    private static function defaultMessage(int $status): string
    {
        if (isset(self::DEFAULT_MESSAGE_BY_STATUS[$status])) {
            return self::DEFAULT_MESSAGE_BY_STATUS[$status];
        }

        return $status >= 500 ? 'Internal server error.' : 'Request failed.';
    }
}
