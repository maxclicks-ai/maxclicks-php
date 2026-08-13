# Changelog

All notable changes to `maxclicks/maxclicks-php` are documented here. This project
follows [Semantic Versioning](https://semver.org).

## Unreleased

### Fixed

- Retries no longer replay writes the server cannot deduplicate. A `POST`, `PATCH`,
  `PUT` or `DELETE` without an `Idempotency-Key` is no longer retried on a timeout,
  a transport error or a `5xx`, which could previously send the same email or create
  the same record twice. Reads, and writes carrying an `Idempotency-Key`, retry as
  before; every request still retries a `429`, which the rate limiter returns before
  the request runs.

### Added

- Optional `idempotencyKey` argument on `broadcasts->send()`, the seventh and last
  operation the API marks as idempotency-aware.
- `support` links (issues, source, docs) in `composer.json`.

## 1.1.0

Full coverage of the Public API v1 surface (55 operations).

### Added

- New resource groups: `domains`, `senders`, `topics`, `segments`, and `broadcasts`.
- `suppressions`: `list`, `batchCreate`, `batchDelete`.
- `events`: `list` (cursor-paginated, returning a `Maxclicks\Pagination\CursorPage`).
- `templates`: `list`, `get`.
- `workflows`: `list`, `get`, `pause`, `unpause`, `listRuns`, `getRun`.
- Optional `idempotencyKey` argument on the six idempotency-safe write endpoints
  (`records->create`, `records->upsert`, `suppressions->batchCreate`,
  `suppressions->batchDelete`, `templates->send`, `workflows->trigger`).
- `MaxclicksException::$issues`, a nullable list of validation problems (populated on
  gates such as the `broadcasts->send` readiness check).
- New DTOs (`Domain`, `DnsRecord`, `Sender`, `Topic`, `Segment`, `SegmentCount`,
  `Template`, `Workflow`, `WorkflowRun`, `Broadcast`, `BroadcastRun`,
  `BroadcastMetrics`, batch-suppression results, and more) and enums (`BadgeColor`,
  `CommunicationChannel`, `TemplateBodyFormat`, `DnsRecordStatus`,
  `BroadcastSchedulingStatus`, `BroadcastRunStatus`, `WorkflowRunStatus`,
  `ContactSource`).

### Changed

- `Suppression` now exposes `scope` and `identifierHash`; `affectedContactCount` is
  nullable (present only on create responses).

### Fixed

- `MaxclicksException` no longer redeclares the built-in `Exception::$code` property,
  which caused a fatal error on current PHP 8.1–8.4 patches. The machine-readable error
  code is still read as `$e->code`.

### Development

- Added `guzzlehttp/guzzle` to `require-dev` so the PSR-18 transport-discovery tests run.

## 1.0.0

Initial release: the original 10 resource groups and 28 operations of the Public API v1.
