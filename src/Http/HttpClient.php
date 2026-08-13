<?php

declare(strict_types=1);

namespace Maxclicks\Http;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Maxclicks\Config;
use Maxclicks\Exceptions\MaxclicksConfigurationException;
use Maxclicks\Exceptions\MaxclicksConnectionException;
use Maxclicks\Exceptions\MaxclicksRateLimitException;
use Maxclicks\Exceptions\MaxclicksTimeoutException;
use Maxclicks\Models\RedirectResult;
use Maxclicks\Version;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Throwable;

/**
 * The transport core: builds PSR-7 requests, sends them through a PSR-18 client,
 * retries the failures {@see Retry::shouldRetry()} deems safe to replay, and
 * unwraps the API envelope.
 *
 * @internal
 */
final class HttpClient
{
    private readonly ClientInterface $client;
    private readonly RequestFactoryInterface $requestFactory;
    private readonly StreamFactoryInterface $streamFactory;

    private readonly \Closure $sleeper;
    private readonly \Closure $random;
    private readonly \Closure $now;

    public function __construct(private readonly Config $config)
    {
        $this->client = $config->httpClient ?? Psr18ClientDiscovery::find();
        $this->requestFactory = $config->requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
        $this->streamFactory = $config->streamFactory ?? Psr17FactoryDiscovery::findStreamFactory();
        $this->sleeper = $config->sleeper ?? static fn (float $seconds) => usleep((int) round($seconds * 1_000_000));
        $this->random = $config->random ?? static fn (): float => mt_rand() / mt_getrandmax();
        $this->now = $config->now ?? static fn (): float => microtime(true);
    }

    /** Sends a request expecting the `{ data }` envelope and returns the unwrapped payload. */
    public function request(Request $request): mixed
    {
        $parsed = $this->send($request);
        $this->collectWarnings($parsed, $request);

        return $this->unwrapData($parsed['body']);
    }

    /**
     * Sends a request expecting the `{ data, pagination }` envelope.
     *
     * @return array{data: list<mixed>, pagination: array<string, mixed>, warnings: list<string>|null}
     */
    public function requestPage(Request $request): array
    {
        $parsed = $this->send($request);
        $warnings = $this->collectWarnings($parsed, $request);
        $body = is_array($parsed['body']) ? $parsed['body'] : [];

        $data = isset($body['data']) && is_array($body['data']) ? array_values($body['data']) : [];
        /** @var array<string, mixed> $pagination */
        $pagination = isset($body['pagination']) && is_array($body['pagination'])
            ? $body['pagination']
            : ['limit' => 0, 'offset' => 0, 'totalCount' => count($data), 'hasMore' => false];

        return ['data' => $data, 'pagination' => $pagination, 'warnings' => $warnings];
    }

    /** Sends a request whose successful body is ignored (empty-body endpoints). */
    public function requestVoid(Request $request): void
    {
        $parsed = $this->send($request);
        $this->collectWarnings($parsed, $request);
    }

    /** Sends a request that ends at a redirect, returning the final landing URL when known. */
    public function requestRedirect(Request $request): RedirectResult
    {
        $parsed = $this->send($request);
        $this->collectWarnings($parsed, $request);
        $location = $parsed['headers']['location'] ?? null;

        return new RedirectResult($parsed['status'], $location);
    }

    private function unwrapData(mixed $body): mixed
    {
        if (is_array($body) && array_key_exists('data', $body)) {
            return $body['data'];
        }

        return $body;
    }

    /**
     * @param array{status: int, headers: array<string, string>, body: mixed} $parsed
     * @return list<string>|null
     */
    private function collectWarnings(array $parsed, Request $request): ?array
    {
        $warnings = null;
        $body = $parsed['body'];
        if (is_array($body) && isset($body['warnings']) && is_array($body['warnings'])) {
            $strings = array_values(array_filter($body['warnings'], 'is_string'));
            if ($strings !== []) {
                $warnings = $strings;
            }
        }

        if ($warnings === null) {
            $warnings = $this->decodeWarningHeader($parsed['headers']['maxclicks-warning-message'] ?? null);
        }

        if ($warnings !== null && $this->config->onWarning !== null) {
            ($this->config->onWarning)($warnings, $request->method, $request->path);
        }

        return $warnings;
    }

    /** @return list<string>|null */
    private function decodeWarningHeader(?string $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $decoded = rawurldecode($value);
        $lines = array_values(array_filter(explode("\n", $decoded), static fn (string $line): bool => $line !== ''));

        return $lines !== [] ? $lines : null;
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: mixed}
     */
    private function send(Request $request): array
    {
        $acceptStatuses = $request->acceptStatuses;

        $attempt = 0;
        while (true) {
            // Rebuild the PSR-7 request each attempt so the body stream is fresh
            // (a stream consumed on a prior attempt would otherwise send empty).
            $httpRequest = $this->buildPsrRequest($request);
            $hasIdempotencyKey = $httpRequest->hasHeader('Idempotency-Key');

            try {
                $response = $this->client->sendRequest($httpRequest);
            } catch (Throwable $error) {
                $transportError = $this->classifyTransportError($error);
                if (Retry::shouldRetry($request->method, $hasIdempotencyKey, null) && $attempt < $this->config->maxRetries) {
                    ($this->sleeper)(Retry::backoffSeconds($attempt, $this->random));
                    $attempt++;
                    continue;
                }

                throw $transportError;
            }

            $parsed = $this->parseResponse($response);
            $status = $parsed['status'];

            $isOk = ($status >= 200 && $status < 300) || in_array($status, $acceptStatuses, true);
            if ($isOk) {
                return $parsed;
            }

            $nowSeconds = (float) ($this->now)();
            $apiError = ErrorFactory::fromResponse($status, $parsed['body'], $parsed['headers'], $nowSeconds);

            if (Retry::shouldRetry($request->method, $hasIdempotencyKey, $status) && $attempt < $this->config->maxRetries) {
                $retryAfter = $apiError instanceof MaxclicksRateLimitException ? $apiError->retryAfterSeconds : null;
                ($this->sleeper)($retryAfter ?? Retry::backoffSeconds($attempt, $this->random));
                $attempt++;
                continue;
            }

            throw $apiError;
        }
    }

    private function buildPsrRequest(Request $request): RequestInterface
    {
        $url = $this->buildUrl($request->path, $request->query);
        $psrRequest = $this->requestFactory->createRequest($request->method, $url);

        foreach ($this->buildHeaders($request) as $name => $value) {
            $psrRequest = $psrRequest->withHeader($name, $value);
        }

        $payload = $this->buildPayload($request);
        if ($payload !== null) {
            $psrRequest = $psrRequest->withBody($this->streamFactory->createStream($payload));
        }

        return $psrRequest;
    }

    /**
     * @param array<string, scalar|array<int, scalar>|null> $query
     */
    private function buildUrl(string $path, array $query): string
    {
        $url = $this->config->baseUrl . $path;
        if ($query === []) {
            return $url;
        }

        $pairs = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_array($value)) {
                foreach ($value as $item) {
                    $pairs[] = rawurlencode($key) . '=' . rawurlencode($this->stringifyScalar($item));
                }
            } else {
                $pairs[] = rawurlencode($key) . '=' . rawurlencode($this->stringifyScalar($value));
            }
        }

        return $pairs === [] ? $url : $url . '?' . implode('&', $pairs);
    }

    private function stringifyScalar(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }

    /**
     * @return array<string, string>
     */
    private function buildHeaders(Request $request): array
    {
        $clientId = 'maxclicks-php/' . Version::VERSION;
        $headers = array_merge([
            'Accept' => 'application/json',
            'User-Agent' => $clientId,
            'X-Maxclicks-Client' => $clientId,
        ], $this->config->defaultHeaders, $request->headers);

        if ($request->auth) {
            if ($this->config->apiKey === null || $this->config->apiKey === '') {
                throw new MaxclicksConfigurationException(
                    'No API key configured. Pass `apiKey` to the Maxclicks client or set the MAXCLICKS_API_KEY environment variable.',
                    code: 'no_api_key',
                );
            }
            $headers['Authorization'] = 'Bearer ' . $this->config->apiKey;
        }

        if ($request->formBody !== null) {
            $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        } elseif ($request->body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        return $headers;
    }

    private function buildPayload(Request $request): ?string
    {
        if ($request->formBody !== null) {
            return http_build_query($request->formBody, '', '&', PHP_QUERY_RFC1738);
        }

        if ($request->body !== null) {
            $encoded = json_encode($request->body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                throw new MaxclicksConfigurationException(
                    'Failed to encode the request body as JSON: ' . json_last_error_msg(),
                    code: 'invalid_body',
                );
            }

            return $encoded;
        }

        return null;
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: mixed}
     */
    private function parseResponse(ResponseInterface $response): array
    {
        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $headers[strtolower($name)] = implode(', ', $values);
        }

        $text = (string) $response->getBody();
        $contentType = $headers['content-type'] ?? null;

        return [
            'status' => $response->getStatusCode(),
            'headers' => $headers,
            'body' => $this->parseBody($text, $contentType),
        ];
    }

    private function parseBody(string $text, ?string $contentType): mixed
    {
        if ($text === '') {
            return null;
        }

        if ($contentType !== null && str_contains($contentType, 'text/') && !str_contains($contentType, 'json')) {
            return $text;
        }

        $decoded = json_decode($text, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }

        return $text;
    }

    private function classifyTransportError(Throwable $error): MaxclicksConnectionException
    {
        $message = $error->getMessage();
        $looksLikeTimeout = stripos($message, 'timed out') !== false
            || stripos($message, 'timeout') !== false;

        if ($looksLikeTimeout) {
            return new MaxclicksTimeoutException(
                'Request timed out.',
                code: 'timeout',
                previous: $error,
            );
        }

        return new MaxclicksConnectionException(
            'Connection error: ' . $message,
            code: 'connection_error',
            previous: $error,
        );
    }
}
