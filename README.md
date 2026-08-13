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
| `maxRetries`     | `2`                              | Extra attempts on 429, 5xx, and transport/timeout errors. Writes are only replayed when they carry an idempotency key (see [Retries](#retries)). |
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

### Retries

Retries use exponential backoff with full jitter (base 0.5s, cap 8s). When a
`Retry-After` header is present on a 429, it is used as the delay floor.

What gets retried is decided by whether a replay could duplicate a side effect:

| Request                                     | Timeout / transport error | 5xx     | 429     |
| ------------------------------------------- | ------------------------- | ------- | ------- |
| `GET` (and other safe methods)              | retried                   | retried | retried |
| Write carrying an `Idempotency-Key`         | retried                   | retried | retried |
| Write without an `Idempotency-Key`          | not retried               | not retried | retried |

A write with no idempotency key cannot be deduplicated by the server, so replaying
it after a timeout could send the same email or create the same record twice; the
error is raised instead. A 429 is the one safe exception, because the rate limiter
rejects the request before it runs. Pass an idempotency key to any of the seven
endpoints below to get full retry coverage on writes.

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
which behaves the same way: iterate it to walk every event, following `nextCursor`
automatically:

```php
foreach ($mc->events->list('purchase_completed', from: '2025-01-01T00:00:00Z') as $event) {
    echo $event->id();
}

$page = $mc->events->list('purchase_completed');
$page->pagination->nextCursor; // pass back as `cursor:` to resume later
```

## Idempotency

Seven write endpoints accept an optional idempotency key as their last argument.
Replaying the same key is safe and never creates a duplicate:

```php
$mc->records->create(
    'students',
    ['email' => 'ada@example.com', 'firstName' => 'Ada'],
    idempotencyKey: 'signup-2025-01',
);
$mc->templates->send('tpl_welcome', ['contact' => ['email' => 'ada@example.com']], 'welcome-ada');
```

Supported on `records->create`, `records->upsert`, `suppressions->batchCreate`,
`suppressions->batchDelete`, `broadcasts->send`, `templates->send`, and
`workflows->trigger`. These are exactly the operations the API marks as
idempotency-aware; the key is also what makes a write safe for the SDK to retry.

## Warnings

Successful responses may include warnings (in the body or, for empty-body endpoints
like `templates.send` and `workflows.trigger`, in the `maxclicks-Warning-Message`
header). Provide an `onWarning` callback to receive them. Paginated results also expose
`$page->warnings`.

## Resource surface

The client covers the full Public API v1 surface. `$idem` below marks an optional
trailing `idempotencyKey` argument.

| Call | Description |
| ---- | ----------- |
| `me()` | Identify the calling API key. |
| `schemas->list($type?, $limit?, $offset?)` | List schemas (type: `contact`/`object`/`event`, repeatable). |
| `schemas->get($schema)` | Get a schema by id or slug. |
| `attributes->list($schema, $limit?, $offset?)` | List a schema's attributes. |
| `records->create($schema, $input, $idem?)` | Create a record. |
| `records->upsert($schema, $input, $idem?)` | Create or update by identity. |
| `records->list($schema, $limit?, $offset?)` | List records. |
| `records->get($schema, $id)` | Get a record. |
| `records->update($schema, $id, $input)` | Patch a record. |
| `records->delete($schema, $id)` | Delete a record. |
| `records->auditTrail($schema, $id, $channel?, $limit?, $offset?)` | List a contact's consent audit trail. |
| `suppressions->list($identifier?, $limit?, $offset?)` | List suppressions (admin key). |
| `suppressions->create($identifier, $reason, $notes?)` | Suppress an email (admin key). |
| `suppressions->batchCreate($suppressions, $idem?)` | Suppress up to 100 identifiers. |
| `suppressions->batchDelete($ids, $idem?)` | Remove up to 100 suppressions. |
| `suppressions->delete($id)` | Remove a suppression. |
| `events->list($schema, $from?, $to?, $cursor?, $limit?)` | List events (cursor pagination). |
| `events->fire($schema, $input)` | Fire one event. |
| `events->fireBatch($schema, $events, $onError?)` | Fire up to 500 events. |
| `domains->list($limit?, $offset?)` | List domains. |
| `domains->get($id)` | Get a domain with live DNS records. |
| `senders->list($limit?, $offset?)` | List sender profiles. |
| `topics->list($limit?, $offset?)` | List communication topics. |
| `topics->get($id)` | Get a topic. |
| `segments->list($limit?, $offset?)` | List segments. |
| `segments->create($params)` | Create a segment from AI `requirements`. |
| `segments->get($id)` | Get a segment. |
| `segments->delete($id)` | Delete a segment. |
| `segments->count($id)` | Get the segment's match count and schema total. |
| `segments->listContacts($id, $limit?, $offset?)` | List contacts matching the segment. |
| `broadcasts->list($limit?, $offset?)` | List broadcasts. |
| `broadcasts->get($id)` | Get a broadcast. |
| `broadcasts->update($id, $params)` | Update a broadcast (content not editable here). |
| `broadcasts->send($id, $params?, $idem?)` | Send now or schedule (422 gate with `$e->issues`). |
| `broadcasts->listRuns($id, $limit?, $offset?)` | List per-recipient runs. |
| `broadcasts->getMetrics($id)` | Get aggregated email metrics. |
| `templates->list($limit?, $offset?)` | List templates. |
| `templates->get($id)` | Get a template. |
| `templates->send($templateId, $data, $idem?)` | Send a stored template. |
| `webhooks->create($params)` | Create a webhook (returns signing secret). |
| `webhooks->list($limit?, $offset?)` | List webhooks. |
| `webhooks->get($id)` | Get a webhook. |
| `webhooks->update($id, $params)` | Update a webhook. |
| `webhooks->delete($id)` | Delete a webhook. |
| `webhooks->rotateSecret($id)` | Rotate the signing secret. |
| `workflows->list($limit?, $offset?)` | List workflows. |
| `workflows->get($id)` | Get a workflow. |
| `workflows->pause($id)` | Pause a workflow. |
| `workflows->unpause($id)` | Resume a workflow. |
| `workflows->listRuns($id, $limit?, $offset?)` | List a workflow's runs. |
| `workflows->getRun($id, $runId)` | Get a workflow run with step history. |
| `workflows->trigger($reference, $body, $idem?)` | Trigger a workflow's incoming-webhook step. |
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
`Retry-After`, on reads and writes alike, since a rate-limited request never ran.

## Development

```bash
composer install
composer test        # phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
```

## License

MIT. See [LICENSE](LICENSE).
