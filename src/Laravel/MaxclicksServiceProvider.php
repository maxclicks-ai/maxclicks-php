<?php

declare(strict_types=1);

namespace Maxclicks\Laravel;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use Maxclicks\Config;
use Maxclicks\Maxclicks;

/**
 * Registers the {@see Maxclicks} client as a shared singleton, reads configuration
 * from `config/maxclicks.php` (falling back to `config/services.php` under the
 * `maxclicks` key), and publishes the config file.
 */
final class MaxclicksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->configPath(), 'maxclicks');

        $this->app->singleton(Maxclicks::class, static function (Container $app): Maxclicks {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('maxclicks', []);
            /** @var array<string, mixed> $services */
            $services = $app['config']->get('services.maxclicks', []);

            $apiKey = $config['api_key'] ?? ($services['key'] ?? ($services['api_key'] ?? null));

            /** @var array<string, string> $defaultHeaders */
            $defaultHeaders = $config['default_headers'] ?? [];

            return new Maxclicks(new Config(
                apiKey: is_string($apiKey) ? $apiKey : null,
                baseUrl: is_string($config['base_url'] ?? null) ? $config['base_url'] : Config::DEFAULT_BASE_URL,
                timeout: isset($config['timeout']) ? (float) $config['timeout'] : Config::DEFAULT_TIMEOUT_SECONDS,
                maxRetries: isset($config['max_retries']) ? (int) $config['max_retries'] : Config::DEFAULT_MAX_RETRIES,
                defaultHeaders: $defaultHeaders,
            ));
        });

        $this->app->alias(Maxclicks::class, 'maxclicks');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                $this->configPath() => $this->app->configPath('maxclicks.php'),
            ], 'maxclicks-config');
        }
    }

    /**
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [Maxclicks::class, 'maxclicks'];
    }

    private function configPath(): string
    {
        return dirname(__DIR__, 2) . '/config/maxclicks.php';
    }
}
