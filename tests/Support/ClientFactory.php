<?php

declare(strict_types=1);

namespace Maxclicks\Tests\Support;

use Maxclicks\Config;
use Maxclicks\Maxclicks;
use Nyholm\Psr7\Factory\Psr17Factory;

/** Builds a {@see Maxclicks} client wired to a {@see MockClient} with deterministic seams. */
final class ClientFactory
{
    /**
     * @param array<string, mixed> $overrides
     */
    public static function make(MockClient $mock, array $overrides = []): Maxclicks
    {
        $factory = new Psr17Factory();

        $config = new Config(
            apiKey: array_key_exists('apiKey', $overrides) ? $overrides['apiKey'] : 'sk_test_123',
            baseUrl: $overrides['baseUrl'] ?? 'https://api.example.test/v1',
            timeout: $overrides['timeout'] ?? 60.0,
            maxRetries: $overrides['maxRetries'] ?? 2,
            httpClient: $mock,
            requestFactory: $factory,
            streamFactory: $factory,
            defaultHeaders: $overrides['defaultHeaders'] ?? [],
            onWarning: $overrides['onWarning'] ?? null,
            // Deterministic seams: never actually sleep, fixed jitter and clock.
            sleeper: static fn (float $seconds) => null,
            random: static fn (): float => 0.5,
            now: static fn (): float => 1_700_000_000.0,
        );

        return new Maxclicks($config);
    }
}
