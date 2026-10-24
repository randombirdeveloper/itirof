# Architecture

This document describes how the framework is structured. Rules that bind agents live in `agent.md`; this file explains the design behind them.

---

## 1. Design Goals

- A small, domain-agnostic core.
- Every product feature is an extension; every visual output is a theme.
- Strict separation of concerns through layers.
- Security, localization, and testability built in rather than bolted on.

---

## 2. Layers

```
Request → Middleware → Controller → Service → Repository → Entity → MariaDB
                           ↓
                     Response DTO / View data → Twig → Response
```

| Layer | Namespace | Responsibility |
|---|---|---|
| Controller | `App\Controllers` | Maps HTTP to application calls; builds Request DTOs; prepares view data |
| Service | `App\Services` | Business rules, transactions, hook dispatch |
| Repository | `App\Repositories` | Queries and persistence; decides eager or lazy loading |
| Entity | `App\Entities` | Table representation and chainable ORM API; delegates to its Repository |
| DTO | `App\DTO` | Input validation and output shaping |
| Mapper | `App\Mappers` | Entity to Response DTO conversion |
| Support | `App\Support` | Sanitizer, LocalizedDate, Uploader, Seo, Slugger, Formatter |
| Kernel | `App\Kernel` | Boot, container, providers |

Dependencies point downward only. A layer never calls upward and never skips a layer.

---

## 3. Boot Sequence

1. `public/index.php` creates the `Application` and passes the PSR-7 request.
2. `Application::boot()` registers providers in order: config, logger, cache, database, i18n, view, security, router, middleware, hooks, extensions.
3. The `ExtensionManager` loads attached extensions and registers their routes, middleware, hooks, permissions, translations, and assets.
4. `HttpKernel::handle()` runs the middleware pipeline and dispatches to the matched controller.

```php
<?php

declare(strict_types=1);

namespace App\Kernel;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class Application
{
    public function __construct(
        private readonly Container $container,
        private readonly ProviderRegistry $providers,
    ) {}

    public function boot(): void
    {
        $this->providers->registerAll($this->container);
        $this->providers->bootAll($this->container);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->container->get(HttpKernel::class)->handle($request);
    }
}
```

---

## 4. Container and Providers

- A PSR-11 container with autowiring from constructor types.
- Interfaces bind to implementations in `ServiceProvider` classes.
- Providers are discovered automatically; extensions contribute their own providers.
- Services are shared by default; stateless request-scoped objects are created per request.

---

## 5. Configuration and Files

- Configuration is read from `config/*.php` and the environment, and exposed through typed config objects.
- Config keys are enums (`ConfigKey`).
- Every path comes from `FileConfig`, for example `FileConfig::CONFIG`, `FileConfig::VIEWS`, `FileConfig::LANG`, `FileConfig::STORAGE`, `FileConfig::EXTENSIONS`, `FileConfig::THEMES`.
- `FileLoader` is the only class that reads or includes files, and it enforces `realpath` plus allowed-root checks.

---

## 6. Routing

- Routes are registered by the core, themes, and extensions, then compiled and cached.
- Each route has an enum name, a translation key per locale for its slug, parameter constraints, a middleware group, and an optional **locale lock**.
- Resolution order: locale prefix, slug lookup in that locale, route match, parameter validation.
- A locked route keeps its configured locale in the URL even when the content language changes.
- Unknown routes return a localized 404 Response DTO.

---

## 7. Middleware Pipeline

- Implements PSR-15. Classes in `app/Middleware/` are found by scanning and read their `#[MiddlewareMeta]` attribute.
- The `MiddlewareRegistry` filters by active state, sorts by priority, and builds the pipeline.

| Order | Middleware | Purpose |
|---|---|---|
| 1 | ErrorHandling | Convert exceptions to safe responses |
| 2 | SecurityHeaders | CSP, HSTS, framing, content type |
| 3 | Locale | Resolve locale |
| 4 | Session | Redis-backed secure session |
| 5 | RateLimit | Throttle by key |
| 6 | Csrf | Validate token on state-changing requests |
| 7 | Authentication | Identify the user |
| 8 | Authorization | RBAC permission check |
| 9 | Logging | Audit and access log |

```php
#[MiddlewareMeta(name: MiddlewareName::CSRF, priority: 60, group: MiddlewareGroup::WEB)]
final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly CsrfGuard $guard) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $this->guard->assertValid($request);

        return $handler->handle($request);
    }
}
```

---

## 8. ORM

### 8.1 Concepts

- `BaseEntity` provides state tracking, fill, hydrate, `save`, `update`, `delete`, soft delete, timestamps, and optimistic locking.
- `EntityQuery` is the chainable query object returned by `Entity::query()`.
- `Repository` wraps queries for one entity and owns eager or lazy decisions.
- `SchemaBuilder` creates tables for migrations. `QueryBuilder` compiles queries with bound parameters.
- No raw SQL exists in application code.

### 8.2 Entity Declaration

```php
#[Table(TableName::USERS)]
#[Fillable(UserColumn::NAME, UserColumn::EMAIL, UserColumn::STATUS)]
#[Hidden(UserColumn::PASSWORD_HASH)]
final class User extends BaseEntity
{
    public function status(): UserStatus
    {
        return UserStatus::from($this->get(UserColumn::STATUS));
    }

    public function roles(): Relation
    {
        return $this->belongsToMany(Role::class, TableName::USER_ROLES);
    }
}
```

### 8.3 Usage

```php
$user = User::query()->with([UserRelation::ROLES])->find($id);

$pending = User::query()
    ->where(UserColumn::STATUS, UserStatus::PENDING)
    ->orderBy(UserColumn::CREATED_AT)
    ->findAll();

$user->fill($dto->toAttributes())->save();
$user->delete();
```

### 8.4 Loading Strategy

| Situation | Strategy |
|---|---|
| Lists, tables, loops reading relations | Eager (`with`) |
| Single record and rarely used relation | Lazy |
| Heavy aggregate | Dedicated repository method with a defined projection |

The chosen strategy per relation is recorded in `MEMORY.md`.

---

## 9. DTO Flow

```
HTTP input → Request DTO (validate, cast, reject unknown) → Service → Entity
Entity → Mapper → Response DTO → JSON or view data
```

Request DTOs are `final readonly` and built by a `RequestDtoFactory` that applies validation rules from attributes. Response DTOs list only fields meant for the client.

---

## 10. View Layer

- Twig environment with autoescape on and a sandboxed extension set.
- Functions available to templates: `t()` for translations, `hook()` for hook points, `asset()` for loader output, `route()` for localized URLs, `csrf()` for tokens.
- Controllers pass ready-made values. Templates never compute, query, or format business data.
- Template lookup order: active theme, parent theme, extension views, core views.

---

## 11. Hooks, Extensions, Themes

- `HookDispatcher` supports **actions** (side effects) and **filters** (value transformation) with priorities.
- Themes declare hook points in Twig; extensions bind listeners through their manifest.
- `ExtensionManager` runs lifecycle operations and stores state in `ExtensionStatus`.
- Full specification: `docs/EXTENSIONS.md`.

---

## 12. i18n

- `Translator` loads `resources/lang/{locale}/{group}.php` plus theme and extension namespaces.
- `LocaleResolver` order: locked route locale, URL prefix, user preference, cookie, `Accept-Language`, default.
- Full rules: `docs/I18N.md`.

---

## 13. Security Architecture

- Secure defaults: deny by default, escape by default, validate by default.
- Sessions in Redis with regeneration on privilege change.
- RBAC tables: `roles`, `permissions`, `role_permissions`, `user_roles`.
- Central rate limiter in Redis, applied by middleware.
- Full list: `docs/SECURITY.md`.

---

## 14. Errors and Logging

- Exceptions are typed per layer (`ValidationException`, `AuthorizationException`, `NotFoundException`, and so on) and carry i18n keys, never literal text.
- `ErrorHandlingMiddleware` converts them into safe localized responses; stack traces never reach the client in production.
- PSR-3 logger with channels from `LogChannel`. Security events are logged; secrets and personal data are masked.

---

## 15. Caching

- PSR-6/16 over Redis. Keys come from `CacheKey` and include locale and tenant context where relevant.
- Compiled routes, permissions, and translations are cached and invalidated on change.

---

## 16. CLI

`bin/console` offers migrations, seeders, extension lifecycle commands, cache clearing, route listing, and scaffolding (`make:entity`, `make:service`, `make:extension`). Command names and output text come from enums and i18n keys.

---

## 17. Directory Structure

```
app/
├── Config/
├── Contracts/
├── Controllers/
├── DTO/{Request,Response}/
├── Entities/
├── Enums/
├── Extensions/
├── Kernel/
├── Mappers/
├── Middleware/
├── Repositories/
├── Services/
└── Support/
bin/
config/
database/{migrations,seeders}/
resources/{lang,views}/
themes/
extensions/
assets/{src,dist}/
public/
storage/
tests/{Unit,Integration,Feature,Architecture}/
docker/
docs/
```
