# Platform Services Specification (Queue, Scheduler, Optimizer, Dashboard Widgets)

Binding specification for domain-agnostic core platform services (`Phases 75–78`). All services live in `App\` and remain 100% isolated from domain extensions.

---

## 1. Asynchronous Queue & Job Pipeline (`App\Queue\*`)

### 1.1 Contracts & DTOs
- `App\Contracts\QueueInterface`:
  - `push(string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string`
  - `later(int $delaySeconds, string $jobKey, array $payload = [], QueueName $queue = QueueName::DEFAULT): string`
  - `reserve(QueueName $queue = QueueName::DEFAULT): ?JobPayload`
  - `ack(string $jobId): void`
  - `release(string $jobId, int $delaySeconds = 0, string $error = ''): void`
  - `fail(string $jobId, string $error): void`
  - `pendingCount(?QueueName $queue = null): int`
  - `failedCount(): int`
  - `retryFailed(?string $failedId = null): int`
  - `pruneFailed(int $olderThanSeconds = 604800): int`
- `App\Contracts\JobHandlerInterface`:
  - `key(): string`
  - `handle(JobPayload $job): void`
- `App\Contracts\JobRegistryInterface`:
  - `register(string $key, JobHandlerInterface|string $handler, ?string $extensionNamespace = null): void`
  - `resolve(string $key): JobHandlerInterface`
  - `removeByExtension(string $extensionNamespace): void`
- `App\DTO\Queue\JobPayload` (`final readonly class`):
  - `id`, `jobKey`, `queue`, `payload` (`array<string, mixed>`), `attempts`, `maxAttempts`, `availableAt`, `createdAt`

### 1.2 Drivers & Security Rules
- `QueueDriver` backed enum: `database`, `redis`, `sync`.
- **JSON-only payloads:** Payloads are serialized strictly with `json_encode`/`json_decode`. PHP `serialize`/`unserialize` is forbidden (`agent.md` §7).
- **Allowlist Handler Resolution:** Handlers resolve strictly by registered `jobKey` string via `JobRegistryInterface`. Arbitrary class names in payloads are rejected with `ValidationException`.
- **Database Queue (`DatabaseQueue`):** Uses ORM entities (`QueueJob`, `FailedJob`) and repositories (`QueueJobRepository`, `FailedJobRepository`) backed by `TableName::QUEUE_JOBS` (`queue_jobs`) and `TableName::FAILED_JOBS` (`failed_jobs`). No raw SQL.
- **Redis Queue (`RedisQueue`):** Uses site-scoped keys via `SiteContextInterface` with fallback to `DatabaseQueue` when Redis is unavailable.
- **Sync Queue (`SyncQueue`):** Executes jobs inline for testing or workerless shared hosting when `QUEUE_DRIVER=sync`.
- **Failure Isolation:** Uncaught exceptions inside `QueueWorker` are reported to `ErrorHandlerInterface::report()`, retried with exponential backoff up to `QUEUE_MAX_ATTEMPTS`, moved to `failed_jobs`, and dispatched on `HookName::QUEUE_JOB_FAILED`.

---

## 2. Task Scheduler (`App\Scheduling\*`)

- `App\Contracts\ScheduledTaskInterface`:
  - `key(): string`
  - `cronExpression(): string`
  - `run(): void`
- `App\Contracts\SchedulerInterface`:
  - `register(ScheduledTaskInterface|string $task, ?string $extensionNamespace = null): void`
  - `runDue(?DateTimeImmutable $now = null): array`
  - `removeByExtension(string $extensionNamespace): void`
- `App\Scheduling\CronExpression`: Evaluates 5-field cron expressions (`* * * * *`, `*/5 * * * *`, `0 3 * * *`) in pure PHP without external packages.
- CLI commands: `bin/console queue:work`, `bin/console queue:retry`, `bin/console queue:failed`, `bin/console queue:prune`, `bin/console schedule:run`.

---

## 3. Cache Warmup & Optimizer (`App\Cache\CacheOptimizer`)

- `App\Contracts\CacheWarmerInterface`:
  - `warmup(): array`
  - `clear(): void`
- Pre-compiles and persists:
  1. `FileLoader` realpath map (`storage/cache/file_loader.json`)
  2. `AssetLoader` SRI & version digest map (`storage/cache/asset_digests.json`)
  3. `Translator` locale catalogs (`storage/cache/i18n_*.json`)
  4. `ComponentManifestValidator` component schemas (`storage/cache/component_manifests.json`)
  5. `TwigRenderer` template path map (`storage/cache/twig_map.json`)
  6. `Router` route dispatch table (`storage/cache/routes.json`)
- CLI commands: `bin/console optimize`, `bin/console cache:warmup`, `bin/console optimize:clear`.

---

## 4. Admin Dashboard Widget Hook (`HookName::ADMIN_DASHBOARD_WIDGETS`)

- Filter hook `HookName::ADMIN_DASHBOARD_WIDGETS` receives an array of `App\DTO\Admin\DashboardWidget` DTOs (`key`, `label`, `value`, `icon`, `tone`, `permission`, `url`, `priority`, `extensionNamespace`).
- `AdminDashboardService` dispatches `HookName::ADMIN_DASHBOARD_WIDGETS`, filters widgets through `AuthorizerInterface::can()` (default deny), sorts by `priority`, and passes `extension_widgets` to `themes/admin-default/views/admin/dashboard.twig`.
- Detaching an extension automatically removes its dashboard widgets.

