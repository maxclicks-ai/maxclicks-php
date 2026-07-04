<?php

declare(strict_types=1);

namespace Maxclicks;

use Closure;
use Maxclicks\Exceptions\MaxclicksConfigurationException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Immutable, fully resolved configuration for the {@see Maxclicks} client.
 *
 * Construct it directly, or let {@see Maxclicks::__construct()} build one from a
 * plain options array.
 */
final class Config
{
    public const DEFAULT_BASE_URL = 'https://api.maxclicks.ai/v1';
    public const STAGE_BASE_URL = 'https://api-stage.maxclicks.ai/v1';
    public const DEFAULT_TIMEOUT_SECONDS = 60.0;
    public const DEFAULT_MAX_RETRIES = 2;

    /**
     * @param array<string, string>                   $defaultHeaders Extra headers merged into every request.
     * @param (Closure(list<string>, string, string): void)|null $onWarning Invoked with warnings the API returns.
     * @param (Closure(float): void)|null             $sleeper        Test seam: sleep for N seconds. Defaults to usleep.
     * @param (Closure(): float)|null                 $random         Test seam: a [0,1) random for jitter.
     * @param (Closure(): float)|null                 $now            Test seam: current unix time in seconds.
     */
    public function __construct(
        public readonly ?string $apiKey = null,
        public readonly string $baseUrl = self::DEFAULT_BASE_URL,
        public readonly float $timeout = self::DEFAULT_TIMEOUT_SECONDS,
        public readonly int $maxRetries = self::DEFAULT_MAX_RETRIES,
        public readonly ?ClientInterface $httpClient = null,
        public readonly ?RequestFactoryInterface $requestFactory = null,
        public readonly ?StreamFactoryInterface $streamFactory = null,
        public readonly array $defaultHeaders = [],
        public readonly ?Closure $onWarning = null,
        public readonly ?Closure $sleeper = null,
        public readonly ?Closure $random = null,
        public readonly ?Closure $now = null,
    ) {
    }

    /**
     * Builds a config from a plain options array, applying defaults and reading
     * the `MAXCLICKS_API_KEY` environment variable when no key is supplied.
     *
     * Recognized keys: apiKey, baseUrl, timeout, maxRetries, httpClient,
     * requestFactory, streamFactory, defaultHeaders, onWarning, sleeper, random, now.
     *
     * @param array<string, mixed>|string $options An options array, or a bare API key string.
     */
    public static function fromOptions(array|string $options): self
    {
        if (is_string($options)) {
            $options = ['apiKey' => $options];
        }

        $apiKey = $options['apiKey'] ?? self::readEnvApiKey();
        $baseUrlOption = $options['baseUrl'] ?? self::DEFAULT_BASE_URL;
        $baseUrl = rtrim(is_string($baseUrlOption) ? $baseUrlOption : self::DEFAULT_BASE_URL, '/');

        $httpClient = $options['httpClient'] ?? null;
        $requestFactory = $options['requestFactory'] ?? null;
        $streamFactory = $options['streamFactory'] ?? null;

        /** @var array<string, string> $defaultHeaders */
        $defaultHeaders = is_array($options['defaultHeaders'] ?? null) ? $options['defaultHeaders'] : [];

        return new self(
            apiKey: $apiKey !== null ? (string) $apiKey : null,
            baseUrl: $baseUrl,
            timeout: isset($options['timeout']) ? (float) $options['timeout'] : self::DEFAULT_TIMEOUT_SECONDS,
            maxRetries: isset($options['maxRetries']) ? (int) $options['maxRetries'] : self::DEFAULT_MAX_RETRIES,
            httpClient: $httpClient instanceof ClientInterface ? $httpClient : null,
            requestFactory: $requestFactory instanceof RequestFactoryInterface ? $requestFactory : null,
            streamFactory: $streamFactory instanceof StreamFactoryInterface ? $streamFactory : null,
            defaultHeaders: $defaultHeaders,
            onWarning: self::asClosure($options['onWarning'] ?? null),
            sleeper: self::asClosure($options['sleeper'] ?? null),
            random: self::asClosure($options['random'] ?? null),
            now: self::asClosure($options['now'] ?? null),
        );
    }

    private static function asClosure(mixed $value): ?Closure
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Closure) {
            return $value;
        }

        if (is_callable($value)) {
            return Closure::fromCallable($value);
        }

        throw new MaxclicksConfigurationException(
            'Expected a callable option, got ' . get_debug_type($value) . '.',
            code: 'invalid_callable_option',
        );
    }

    private static function readEnvApiKey(): ?string
    {
        $fromEnv = getenv('MAXCLICKS_API_KEY');
        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        if (isset($_SERVER['MAXCLICKS_API_KEY']) && is_string($_SERVER['MAXCLICKS_API_KEY'])) {
            return $_SERVER['MAXCLICKS_API_KEY'];
        }

        return null;
    }
}
