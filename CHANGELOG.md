# Changelog

All notable changes to `maxclicks/maxclicks-php` are documented here. This project
follows [Semantic Versioning](https://semver.org).

## 1.1.0

Full coverage of the Public API v1 surface (18 resource groups, 89 operations).

### Added

- New resource groups: `imports`, `domains`, `senders`, `topics`, `segments`,
  `broadcasts`, and `apiKeys`.
- `schemas`: `create`, `update`, `delete`.
- `attributes`: `create`.
- `suppressions`: `list`, `get`, `batchCreate`, `batchDelete`.
- `events`: `list` (cursor-paginated, returning a `Maxclicks\Pagination\CursorPage`).
- `templates`: `list`, `create`, `get`, `update`, `delete`, `duplicate`.
- `workflows`: `list`, `get`, `delete`, `pause`, `unpause`, `listRuns`, `getRun`.
- Optional `idempotencyKey` argument on the fourteen idempotency-safe write endpoints
  (`schemas->create`, `records->create`, `records->upsert`, `imports->create`,
  `suppressions->batchCreate`, `suppressions->batchDelete`, `domains->create`,
  `senders->create`, `topics->create`, `broadcasts->create`, `templates->create`,
  `templates->duplicate`, `templates->send`, `workflows->trigger`).
- `MaxclicksException::$issues`, a nullable list of validation problems (populated on
  gates such as the `broadcasts->send` readiness check).
- New DTOs (`Domain`, `DnsRecord`, `Sender`, `Topic`, `Segment`, `SegmentCount`,
  `Import`, `Template`, `Workflow`, `WorkflowRun`, `Broadcast`, `BroadcastRun`,
  `BroadcastMetrics`, `ApiKey`, `ApiKeyWithSecret`, batch-suppression results, and more)
  and enums (`BadgeColor`, `CommunicationChannel`, `TemplateBodyFormat`, `ImportStatus`,
  `DnsRecordStatus`, `BroadcastSchedulingStatus`, `BroadcastRunStatus`,
  `WorkflowRunStatus`, `ContactSource`).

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
