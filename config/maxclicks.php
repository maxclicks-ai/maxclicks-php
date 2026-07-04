<?php

declare(strict_types=1);

use Maxclicks\Config;

return [
    /*
    |--------------------------------------------------------------------------
    | maxclicks API key
    |--------------------------------------------------------------------------
    |
    | Your Public API key. It is sent as a bearer token on every authenticated
    | endpoint. Prefer setting MAXCLICKS_API_KEY in your environment.
    |
    */
    'api_key' => env('MAXCLICKS_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | Defaults to the live Public API. Point at the staging host with
    | https://api-stage.maxclicks.ai/v1 when testing.
    |
    */
    'base_url' => env('MAXCLICKS_BASE_URL', Config::DEFAULT_BASE_URL),

    /*
    |--------------------------------------------------------------------------
    | Timeout and retries
    |--------------------------------------------------------------------------
    */
    'timeout' => (float) env('MAXCLICKS_TIMEOUT', Config::DEFAULT_TIMEOUT_SECONDS),
    'max_retries' => (int) env('MAXCLICKS_MAX_RETRIES', Config::DEFAULT_MAX_RETRIES),

    /*
    |--------------------------------------------------------------------------
    | Default headers
    |--------------------------------------------------------------------------
    |
    | Extra headers merged into every request.
    |
    */
    'default_headers' => [],
];
