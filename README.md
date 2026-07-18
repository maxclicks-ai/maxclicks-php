# maxclicks PHP + Laravel SDK

The official PHP SDK for the [maxclicks](https://maxclicks.ai) Public API v1, with a
thin Laravel bridge (service provider + facade). Idiomatic PHP 8.1+, PSR-18 / PSR-17
transport, typed exceptions, readonly DTOs, and lazy auto-pagination.

- **Package:** `maxclicks/maxclicks-php`
- **Namespace:** `Maxclicks\`
- **Requires:** PHP 8.1+

## Installation

```bash
composer require maxclicks/maxclicks-php
```

The SDK talks to any [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client and
[PSR-17](https://www.php-fig.org/psr/psr-17/) factories. It auto-discovers whatever
is installed via `php-http/discovery`. If you don't already have one, install a
client and PSR-7 implementation, for example:

```bash
composer require guzzlehttp/guzzle nyholm/psr7
```

You may also inject your own client and factories (see [Configuration](#configuration)).

## Quickstart

```php
use Maxclicks\Maxclicks;

$mc = new Maxclicks('sk_live_...'); // or new Maxclicks() to read MAXCLICKS_API_KEY

// Who am I?
$me = $mc->me();
echo $me->user['email'];

// Upsert a contact (input is flat; custom attribute keys are allowed)
$contact = $mc->records->upsert('students', [
    'email' => 'ada@example.com',
    'firstName' => 'Ada',
    'favoriteColor' => 'blue', // custom attribute
]);
echo $contact->id();
echo $contact['favoriteColor']; // unknown keys preserved

// Fire an event
$mc->events->fire('purchase_completed', [
    'eventId' => 'order_123',
    'occurredAt' => '2025-01-01T12:00:00Z',
    'amount' => 49.0,
]);

// Send a stored template
$mc->templates->send('tpl_welcome', [
    'contact' => ['email' => 'ada@example.com'],
]);
```

## Configuration

Pass a bare API key, an options array, or a `Maxclicks\Config` object:

```php
use Maxclicks\Config;
use Maxclicks\Maxclicks;

$mc = new Maxclicks([
    'apiKey' => 'sk_live_...',              // falls back to MAXCLICKS_API_KEY
    'baseUrl' => Config::STAGE_BASE_URL,    // default: https://api.maxclicks.ai/v1
    'timeout' => 60.0,                      // seconds
    'maxRetries' => 2,                      // extra attempts on retryable failures
    'defaultHeaders' => ['X-Trace' => 'abc'],
    'onWarning' => function (array $warnings, string $method, string $path): void {
        error_log('maxclicks warning: ' . implode('; ', $warnings));
    },
    // Inject your own PSR-18 client / PSR-17 factories (optional):
    // 'httpClient' => $psr18Client,
    // 'requestFactory' => $psr17RequestFactory,
    // 'streamFactory' => $psr17StreamFactory,
]);
```

| Option           | Default                          | Notes                                                       |
| ---------------- | -------------------------------- | ----------------------------------------------------------- |
| `apiKey`         | `MAXCLICKS_API_KEY` env          | Bearer token; sent on all but the public endpoints.         |
| `baseUrl`        | `https://api.maxclicks.ai/v1`    | Use `Config::STAGE_BASE_URL` for staging.                   |
| `timeout`        | `60.0` seconds                   | Honored by clients that support it; inject a configured client for strict control. |
| `maxRetries`     | `2`                              | Retries on 429, 5xx, and transport/timeout errors.          |
| `defaultHeaders` | `[]`                             | Merged into every request.                                  |
| `onWarning`      | `null`                           | `fn(array $warnings, string $method, string $path)`.        |

## Error handling

Every failure throws a typed exception extending `Maxclicks\Exceptions\MaxclicksException`.
API errors carry `status`, `code` (nullable), `type`, `issues` (a nullable list of
validation problems, populated on gates such as `broadcasts->send()`), response `headers`,
and the `raw` body.

```php
use Maxclicks\Exceptions\MaxclicksApiException;
use Maxclicks\Exceptions\MaxclicksNotFoundException;
use Maxclicks\Exceptions\MaxclicksRateLimitException;

try {
    $mc->records->get('students', 'missing-id');
} catch (MaxclicksNotFoundException $e) {
    // 404
} catch (MaxclicksRateLimitException $e) {
    sleep((int) ceil($e->retryAfterSeconds ?? 1.0));
} catch (MaxclicksApiException $e) {
    error_log("{$e->status} {$e->code}: {$e->getMessage()}");
}
```

| Exception                             | When                                             |
| ------------------------------------- | ------------------------------------------------ |
| `MaxclicksBadRequestException`        | 400                                              |
| `MaxclicksAuthenticationException`    | 401                                              |
| `MaxclicksPermissionException`        | 403                                              |
| `MaxclicksNotFoundException`          | 404                                              |
| `MaxclicksConflictException`          | 409                                              |
| `MaxclicksUnprocessableEntityException` | 422                                            |
| `MaxclicksRateLimitException`         | 429 (has `retryAfterSeconds`)                    |
| `MaxclicksServerException`            | 5xx                                              |
| `MaxclicksConnectionException`        | transport failure (DNS, TCP, TLS)                |
| `MaxclicksTimeoutException`           | request timed out                                |
| `MaxclicksConfigurationException`     | programmer error (e.g. missing API key)          |

Retries use exponential backoff with full jitter (base 0.5s, cap 8s). When a
`Retry-After` header is present on a 429, it is used as the delay floor.

Some 422s are validation gates rather than batch results. For example, sending a
not-ready broadcast throws `MaxclicksUnprocessableEntityException` with `$e->issues`
listing the specific problems:

```php
use Maxclicks\Exceptions\MaxclicksUnprocessableEntityException;

try {
    $mc->broadcasts->send('broadcast-id');
} catch (MaxclicksUnprocessableEntityException $e) {
    foreach ($e->issues ?? [] as $issue) {
        error_log($issue);
    }
}
```

## Pagination

List methods return a `Maxclicks\Pagination\Page` that is both the current page and a
lazy iterator over every page:

```php
$page = $mc->records->list('students', limit: 100);

// This page only
foreach ($page->data as $record) { /* ... */ }
$page->pagination->totalCount;

// Every record across every page (fetches subsequent pages on demand)
foreach ($mc->records->list('students') as $record) {
    echo $record->id();
}

// Collect everything into an array
$all = $mc->records->list('students')->all();
```

Auto-pagination stops when `hasMore` is false or the offset would exceed 10000.

### Cursor pagination

`events->list()` uses cursor pagination and returns a `Maxclicks\Pagination\CursorPage`,
which behaves the same way — iterate it to walk every event, following `nextCursor`
automatically:

```php
foreach ($mc->events->list('purchase_completed', from: '2025-01-01T00:00:00Z') as $event) {
    echo $event->id();
}

$page = $mc->events->list('purchase_completed');
$page->pagination->nextCursor; // pass back as `cursor:` to resume later
```

## Idempotency

Endpoints that create resources accept an optional idempotency key as their last
argument. Replaying the same key is safe and never creates a duplicate:

```php
$mc->broadcasts->create(
    ['contactSchema' => 'students', 'name' => 'Launch'],
    idempotencyKey: 'launch-2025-01',
);
$mc->domains->create(['name' => 'example.com'], idempotencyKey: 'add-example-com');
```

Supported on `schemas->create`, `records->create`, `records->upsert`, `imports->create`,
`suppressions->batchCreate`, `suppressions->batchDelete`, `domains->create`,
`senders->create`, `topics->create`, `broadcasts->create`, `templates->create`,
`templates->duplicate`, `templates->send`, and `workflows->trigger`.

## Warnings

Successful responses may include warnings (in the body or, for empty-body endpoints
like `templates.send` and `workflows.trigger`, in the `maxclicks-Warning-Message`
header). Provide an `onWarning` callback to receive them. Paginated results also expose
`$page->warnings`.

## Resource surface

The client covers the full Public API v1 surface (18 resource groups). `$idem` below
marks an optional trailing `idempotencyKey` argument.

| Call | Description |
| ---- | ----------- |
| `me()` | Identify the calling API key. |
| `schemas->list($type?, $limit?, $offset?)` | List schemas (type: `contact`/`object`/`event`, repeatable). |
| `schemas->create($params, $idem?)` | Create a schema. |
| `schemas->get($schema)` | Get a schema by id or slug. |
| `schemas->update($schema, $params)` | Update a schema (type and slug are immutable). |
| `schemas->delete($schema)` | Delete a schema. |
| `attributes->list($schema, $limit?, $offset?)` | List a schema's attributes. |
| `attributes->create($schema, $params)` | Create a custom attribute (`definition` or AI `requirements`). |
| `attributes->get($schema, $attribute)` | Get an attribute (`base:<key>`, id, or key). |
| `records->create($schema, $input)` | Create a record. |
| `records->upsert($schema, $input)` | Create or update by identity. |
| `records->list($schema, $limit?, $offset?)` | List records. |
| `records->get($schema, $id)` | Get a record. |
| `records->update($schema, $id, $input)` | Patch a record. |
| `records->delete($schema, $id)` | Delete a record. |
| `records->auditTrail($schema, $id, $channel?, $limit?, $offset?)` | List a contact's consent audit trail. |
| `imports->list($schema, $limit?, $offset?)` | List a schema's imports. |
| `imports->create($schema, $params, $idem?)` | Start an async record import from a file URL. |
| `imports->get($id)` | Get an import. |
| `imports->downloadFailureLog($id)` | Download the failure log as raw CSV (string). |
| `imports->cancel($id)` | Cancel a pending/running import. |
| `suppressions->list($identifier?, $limit?, $offset?)` | List suppressions (admin key). |
| `suppressions->create($identifier, $reason, $notes?)` | Suppress an email (admin key). |
| `suppressions->batchCreate($suppressions, $idem?)` | Suppress up to 100 identifiers. |
| `suppressions->batchDelete($ids, $idem?)` | Remove up to 100 suppressions. |
| `suppressions->get($id)` | Get a suppression. |
| `suppressions->delete($id)` | Remove a suppression. |
| `events->list($schema, $from?, $to?, $cursor?, $limit?)` | List events (cursor pagination). |
| `events->fire($schema, $input)` | Fire one event. |
| `events->fireBatch($schema, $events, $onError?)` | Fire up to 500 events. |
| `events->get($id)` | Get a fired event. |
| `domains->list($limit?, $offset?)` | List domains. |
| `domains->create($params, $idem?)` | Register a domain (admin key; returns DNS records). |
| `domains->get($id)` | Get a domain with live DNS records. |
| `domains->delete($id)` | Delete a domain (admin key). |
| `domains->verify($id)` | Re-check DNS and refresh verification (admin key). |
| `senders->list($limit?, $offset?)` | List sender profiles. |
| `senders->create($params, $idem?)` | Create a sender profile. |
| `senders->get($id)` | Get a sender. |
| `senders->update($id, $params)` | Update a sender. |
| `senders->delete($id)` | Delete a sender. |
| `topics->list($limit?, $offset?)` | List communication topics. |
| `topics->create($params, $idem?)` | Create a topic. |
| `topics->get($id)` | Get a topic. |
| `topics->update($id, $params)` | Update a topic (channel is immutable). |
| `topics->delete($id, $force?)` | Delete a topic (`$force` bypasses the in-use check). |
| `segments->list($limit?, $offset?)` | List segments. |
| `segments->create($params)` | Create a segment from AI `requirements`. |
| `segments->get($id)` | Get a segment. |
| `segments->update($id, $params)` | Update a segment (`requirements` regenerates it). |
| `segments->delete($id)` | Delete a segment. |
| `segments->count($id)` | Get the segment's match count and schema total. |
| `segments->listContacts($id, $limit?, $offset?)` | List contacts matching the segment. |
| `broadcasts->list($limit?, $offset?)` | List broadcasts. |
| `broadcasts->create($params, $idem?)` | Create a broadcast. |
| `broadcasts->get($id)` | Get a broadcast. |
| `broadcasts->update($id, $params)` | Update a broadcast (content not editable here). |
| `broadcasts->delete($id)` | Delete a broadcast. |
| `broadcasts->send($id, $params?)` | Send now or schedule (422 gate with `$e->issues`). |
| `broadcasts->generateAudience($id, $params)` | Generate a custom-filter audience from AI `requirements`. |
| `broadcasts->listRuns($id, $limit?, $offset?)` | List per-recipient runs. |
| `broadcasts->getMetrics($id)` | Get aggregated email metrics. |
| `templates->list($limit?, $offset?)` | List templates. |
| `templates->create($params, $idem?)` | Create a template. |
| `templates->get($id)` | Get a template. |
| `templates->update($id, $params)` | Update a template. |
| `templates->delete($id)` | Delete a template. |
| `templates->duplicate($id, $idem?)` | Duplicate a template. |
| `templates->send($templateId, $data)` | Send a stored template. |
| `webhooks->create($params)` | Create a webhook (returns signing secret). |
| `webhooks->list($limit?, $offset?)` | List webhooks. |
| `webhooks->get($id)` | Get a webhook. |
| `webhooks->update($id, $params)` | Update a webhook. |
| `webhooks->delete($id)` | Delete a webhook. |
| `webhooks->rotateSecret($id)` | Rotate the signing secret. |
| `workflows->list($limit?, $offset?)` | List workflows. |
| `workflows->get($id)` | Get a workflow. |
| `workflows->delete($id)` | Delete a workflow. |
| `workflows->pause($id)` | Pause a workflow. |
| `workflows->unpause($id)` | Resume a workflow. |
| `workflows->listRuns($id, $limit?, $offset?)` | List a workflow's runs. |
| `workflows->getRun($id, $runId)` | Get a workflow run with step history. |
| `workflows->trigger($reference, $body)` | Trigger a workflow's incoming-webhook step. |
| `apiKeys->list($limit?, $offset?)` | List API keys (admin key). |
| `apiKeys->create($params?)` | Create an API key (admin key; returns the secret once). |
| `apiKeys->delete($id)` | Revoke an API key (admin key). |
| `forms->submit($formId, $submission)` | Submit a public form (no auth). |
| `forms->confirmDoubleOptIn($formId, $token)` | Confirm double opt-in (no auth, redirect). |
| `emails->unsubscribeOneClick($emailId)` | RFC 8058 one-click unsubscribe (no auth, redirect). |

### Records and events preserve unknown keys

Records and events are flat and carry arbitrary custom-attribute keys. The `Record` and
`Event` models keep the full payload, reachable via array access, `get()`, or `toArray()`,
plus typed accessors for base fields:

```php
$record->id();
$record->email();
$record->tags();
$record['customAttribute'];
$record->get('customAttribute');
$record->toArray();
```

### Batch event fire

`events->fireBatch()` returns a `BatchFireResult`. The API returns HTTP 422 when a batch
has failures; the SDK treats that as a normal result (not an exception) and parses it:

```php
$result = $mc->events->fireBatch('purchase', [
    ['eventId' => 'a', 'amount' => 10],
    ['eventId' => 'b', 'amount' => 20],
], onError: 'continue');

if ($result->hasFailures()) {
    foreach ($result->results as $item) {
        if (! $item->isAccepted()) {
            error_log("event {$item->index} failed: " . ($item->error['message'] ?? ''));
        }
    }
}
```

## Laravel

The package ships a service provider and a `Maxclicks` facade, auto-discovered by
Laravel. Set your key in the environment:

```dotenv
MAXCLICKS_API_KEY=sk_live_...
# optional:
MAXCLICKS_BASE_URL=https://api.maxclicks.ai/v1
MAXCLICKS_TIMEOUT=60
MAXCLICKS_MAX_RETRIES=2
```

Publish the config file (optional):

```bash
php artisan vendor:publish --tag=maxclicks-config
```

Use the facade or resolve the singleton from the container:

```php
use Maxclicks\Laravel\Maxclicks;

// The facade forwards method calls (like me()) to the shared client:
$me = Maxclicks::me();

// Resource groups are properties, so reach them through the resolved instance:
$contact = Maxclicks::getFacadeRoot()->records->upsert('students', ['email' => 'ada@example.com']);
// equivalently:
$contact = app(\Maxclicks\Maxclicks::class)->records->upsert('students', ['email' => 'ada@example.com']);

// or inject the client
public function __construct(private \Maxclicks\Maxclicks $maxclicks) {}
```

The client also falls back to `config/services.php` under the `maxclicks` key
(`['maxclicks' => ['key' => env('MAXCLICKS_API_KEY')]]`).

## Rate limits

The Public API allows roughly **100 read requests/second** and **25 write
requests/second** per key. The SDK automatically retries `429` responses honoring
`Retry-After`.

## Development

```bash
composer install
composer test        # phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
```

## License

MIT. See [LICENSE](LICENSE).
