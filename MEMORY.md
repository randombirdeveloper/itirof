# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Split into `docs/memory/*.md` once it exceeds 300 lines.

- **Last updated:** 2026-10-24
- **Current roadmap phase:** Phase 13 in progress (Steps 13.1–13.3 complete; Steps 13.4–13.6 and Phases 14–19 pending per `docs/PAGEBUILDER.md`)
- **Last commit:** `32eacb5`

---

## 1. Project Summary

Domain-agnostic PHP framework (`app/framework`, root namespace `App\`). No fixed orientation (not a blog, forum, shop, or CMS). All domain features are extensions; all visual output is a theme. Governing rules: `agent.md`.

---

## 2. Stack and Versions

| Component | Version | Notes |
|---|---|---|
| PHP | 8.5.11 CLI / `8.4.1-fpm-alpine3.20` Docker | PHP-FPM only |
| MariaDB | `11.4.4` LTS | internal network only |
| Redis | `7.4.1-alpine3.20` | password protected |
| Twig | `v3.30.0` | autoescape on |
| phpMyAdmin | `5.2.1` | `dev` profile only |
| Composer | `2.10.3` | `composer audit` in CI |
| PHPUnit | `12.5.40` | Unit, Integration, Feature, Architecture |
| PHPStan | `2.3.1` | `level: max` |
| PHP-CS-Fixer | `v3.75.0` | `@PER-CS2.0` |

Root namespace: `App\` (PSR-4).

---

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel` | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `Providers/*` | active |
| `app/Console` | `ConsoleKernel`, `Commands/*` (`MigrateCommand`, `MigrateRollbackCommand`, `SeedCommand`, `CacheClearCommand`, `RouteListCommand`, `AssetsPublishCommand`, `ExtensionLifecycleCommand`, `MakeScaffoldCommand`), `bin/console` | active |
| `app/Config` | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository` | active |
| `app/Contracts` | Layer and service interfaces | active |
| `app/Attributes` | `MiddlewareMeta`, `Rule`, `Table`, `Fillable`, `Hidden` | active |
| `app/Exceptions` | Typed exceptions carrying `LangKey` and `HttpStatus` | active |
| `app/Logging` | PSR-3 `Logger` and `LoggerFactory` with secret masking | active |
| `app/Http` | PSR-7/17 messages (`Message/*`), `Routing/*`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder` | active |
| `app/Database` | `ConnectionManager`, `QueryBuilder`, `TableBlueprint`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner` | active |
| `app/I18n` | `Translator`, `LocaleResolver` | active |
| `app/View` | `TwigRenderer` | active |
| `app/Assets` | `AssetLoader` | active |
| `app/Hooks` | `HookDispatcher`, `HookContext` | active |
| `app/Extensions` | `ManifestValidator`, `ThemeManager`, `ExtensionRegistrar`, `ExtensionRuntime`, `ExtensionManager` | active |
| `app/Cache` | `RedisCache` (`ext-redis` `SETEX`/`INCR`+`EXPIRE`), `FileCache` (`storage/cache/store` with `flock` atomic `incrementScoped`, TTL, host/locale isolation) | active |
| `app/Support` | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient` | active |
| `app/Security` | `SessionManager`, `CsrfGuard`, `RateLimiter`, `RedirectGuard` | active |
| `app/Controllers` | `SystemController`, `UserController`, `AuthController` | active |
| `app/Services` | `SystemStatusService`, `UserService`, `Authorizer`, `AuthService`, `PasswordResetService`, `EmailVerificationService`, `AuditLogger` | active |
| `app/Repositories` | `BaseRepository`, `UserRepository`, `RoleRepository`, `PermissionRepository`, `ExtensionRepository` | active |
| `app/Entities` | `BaseEntity`, `EntityRelationTrait`, `EntityQuery`, `EntityCollection`, `Relation`, `User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`, `ExtensionRecord` | active |
| `app/DTO` | `RequestDtoFactory`, Request and Response DTOs | active |
| `app/Mappers` | `SystemStatusMapper`, `UserMapper` | active |
| `app/Enums` | All backed enums | active |
| `app/Middleware` | `ErrorHandlingMiddleware`, `SecurityHeadersMiddleware`, `LocaleMiddleware`, `SessionMiddleware`, `RateLimitMiddleware`, `CsrfMiddleware`, `AuthenticationMiddleware`, `AuthorizationMiddleware`, `LoggingMiddleware` | active |
| `extensions/`, `themes/` | `extensions/example`, `themes/default` | active |
| `resources/lang`, `resources/views` | `en`/`tr` translations, core Twig views | active |
| `assets/src`, `assets/dist` | `loader.js`, `modules/ConfirmDelete.js`, `app.css` | active |
| `database/migrations`, `database/seeders` | Schema and seed data | active |
| `storage/`, `tests/`, `docker/`, `deploy/hosting/`, `docs/`, `public/` | Storage, tests, Docker configs, non-Docker hosting (`htaccess.apache`, `user.ini`, `nginx.vps.conf`, `build.sh`, `docs/HOSTING.md`), front controller (`index.php`, `.htaccess`, `.user.ini`) | active |

---

## 4. Layer Map

| Layer | Classes |
|---|---|
| Kernel & Console | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `ConsoleKernel`, `Commands/*`, `CoreServiceProvider`, `HttpServiceProvider`, `DatabaseServiceProvider`, `ViewServiceProvider`, `SupportServiceProvider`, `SecurityServiceProvider` |
| Config & Cache | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository`, `RedisCache`, `FileCache` |
| Http, View, Assets, Hooks & Extensions | `Stream`, `Uri`, `UploadedFile`, `MessageTrait`, `Response`, `ServerRequest`, `HttpFactory`, `RouteDefinition`, `RouteMatch`, `Router`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder`, `Translator`, `LocaleResolver`, `TwigRenderer`, `AssetLoader`, `HookDispatcher`, `HookContext`, `ManifestValidator`, `ThemeManager`, `ExtensionRegistrar`, `ExtensionRuntime`, `ExtensionManager` |
| Database | `ConnectionManager`, `QueryBuilder`, `TableBlueprint`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner` |
| Support & Security | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient`, `RedirectGuard`, `SessionManager`, `CsrfGuard`, `RateLimiter` |
| Controllers | `SystemController`, `UserController`, `AuthController` |
| Services | `SystemStatusService`, `UserService`, `Authorizer`, `AuthService`, `PasswordResetService`, `EmailVerificationService`, `AuditLogger` |
| Repositories | `BaseRepository`, `UserRepository`, `RoleRepository`, `PermissionRepository`, `ExtensionRepository` |
| Entities | `BaseEntity`, `EntityRelationTrait`, `EntityQuery`, `EntityCollection`, `Relation`, `User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`, `ExtensionRecord` |
| DTOs & Mappers | `RequestDtoFactory`, `HealthCheckRequest`, `LoginRequest`, `RegisterUserRequest`, `ShowUserRequest`, `AuthStatusResponse`, `ErrorResponse`, `SystemStatusResponse`, `UserResponse`, `SystemStatusMapper`, `UserMapper` |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| `LangKey`, `TranslationParam`, `CommandName` | Translation keys, placeholder parameter names, CLI command names | `Translator`, `ConsoleKernel`, Exceptions, Enums, Views |
| `ViewName`, `ViewKey`, `HookName`, `AllowedFileType` | View templates, context keys, hook points, upload MIME types | `TwigRenderer`, `HookDispatcher`, `Uploader` |
| `CacheKey`, `CacheDriver`, `SessionKey`, `SecurityEvent`, `PermissionKey` | Cache scopes, cache driver (`redis`, `file`), session keys, security audit events, RBAC permission keys | `RedisCache`, `FileCache`, `SecurityServiceProvider`, `SessionManager`, `CsrfGuard`, `AuditLogger`, `AuthService`, `Authorizer` |
| `HttpStatus`, `HttpMethod`, `RouteName`, `RouteParam`, `MiddlewareName`, `MiddlewareGroup`, `RuleName` | HTTP and routing enums | `app/Http/*`, `app/Middleware/*`, `app/DTO/*` |
| `LogChannel`, `ConfigKey`, `Environment`, `Locale` | Kernel and config enums | `app/Logging/*`, `app/Config/*`, `app/Kernel/*` |
| `TableName`, `UserColumn`, `RoleColumn`, `PermissionColumn`, `PivotColumn`, `ExtensionColumn`, `ExtensionStatus`, `UserStatus`, `UserRelation`, `RoleRelation`, `RelationType`, `SortDirection`, `SqlOperator` | ORM, Extension, and Database enums | `app/Database/*`, `app/Entities/*`, `app/Repositories/*`, `app/Extensions/*` |

---

## 6. Entities and Tables

| Entity | Table | Relations | Eager/Lazy choice |
|---|---|---|---|
| `User` | `TableName::USERS` | `roles` (`belongsToMany`), `audit_logs` (`hasMany`), `password_reset` (`hasOne`) | Eager via `User::with([...])` |
| `Role` | `TableName::ROLES` | `permissions` (`belongsToMany`), `users` (`belongsToMany`) | Eager via `Role::with([...])` |
| `Permission` | `TableName::PERMISSIONS` | — | — |
| `AuditLog` | `TableName::AUDIT_LOGS` | `user` (`belongsTo`) | Lazy or eager |
| `PasswordResetToken` | `TableName::PASSWORD_RESETS` | `user` (`belongsTo`) | Lazy or eager |
| `ExtensionRecord` | `TableName::EXTENSIONS` | — | — |

---

## 7. Routes

| Name (enum) | Locales and slugs | Locked locale | Middleware | Controller |
|---|---|---|---|---|
| `RouteName::HEALTH` | `/health` (non-localized) | `null` | `MiddlewareGroup::API` | `SystemController::health` |
| `RouteName::HOME` | `/en/home`, `/tr/anasayfa` | `null` | `MiddlewareGroup::WEB` | `SystemController::home` |
| `RouteName::ABOUT` | `/en/about`, `/tr/hakkimizda` | `null` | `MiddlewareGroup::WEB` | `SystemController::health` |
| `RouteName::USER_PROFILE` | `/en/users/{id}`, `/tr/kullanicilar/{id}` | `null` | `MiddlewareGroup::WEB` | `UserController::show` |
| `RouteName::AUTH_REGISTER` | `/en/register`, `/tr/kayit` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController::register` |
| `RouteName::AUTH_LOGIN` | `/en/login`, `/tr/giris` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController::login` |
| `RouteName::AUTH_LOGOUT` | `/en/logout`, `/tr/cikis` (`POST`) | `null` | `MiddlewareGroup::WEB` | `AuthController::logout` |

---

## 8. Middleware

| Name | Priority | Group | Active |
|---|---|---|---|
| `MiddlewareName::ERROR_HANDLING` | 10 | `GLOBAL` | active |
| `MiddlewareName::SECURITY_HEADERS` | 20 | `GLOBAL` | active |
| `MiddlewareName::LOCALE` | 30 | `GLOBAL` | active |
| `MiddlewareName::SESSION` | 40 | `GLOBAL` | active |
| `MiddlewareName::RATE_LIMIT` | 50 | `GLOBAL` | active |
| `MiddlewareName::CSRF` | 60 | `WEB` | active |
| `MiddlewareName::AUTHENTICATION` | 70 | `WEB` | active |
| `MiddlewareName::AUTHORIZATION` | 80 | `WEB` | active |
| `MiddlewareName::LOGGING` | 90 | `GLOBAL` | active |

---

## 9. Extensions, Themes, Hooks

| Item | Type | Status | Hook points or hooks used |
|---|---|---|---|
| `HookDispatcher` | Core Hook System | active | All `HookName` cases |
| `themes/default` | Sample Theme (`vendor/default-theme`) | active | Provides all standard layout hook points |
| `extensions/example` | Sample Extension (`vendor/example`) | available | Hooks `header.after` via `HeaderBadge` |
| `ExtensionRegistrar`, `ExtensionRuntime` | Core (Phase 13.1–13.2) | active | Shared extension registration; runtime boot of `ATTACHED` extensions with failure isolation (`FAILED`) and zero DB writes |
| `ExtensionDependencyGuard` | Core (Phase 13.4) | planned | Dependency guard for install, attach, detach, uninstall |
| `ThemeComponentRegistry` | Core contract (Phase 14) | planned | Reads `theme.json` `components`; see `docs/EXTENSIONS.md` §11 |
| `extensions/menu` | Extension (Phase 15) | planned | Registers `menu` component; permissions `menu.view`, `menu.manage` |
| `extensions/pagebuilder` | Extension (Phases 16–18) | planned | `dependencies` includes `vendor/menu`; action `layout.slot` via Twig `hook()`; permissions `pagebuilder.view`, `pagebuilder.edit`, `pagebuilder.publish`; primitives `container`, `row`, `column`, `section` |

---

## 10. i18n

| Key group | File | Locales complete |
|---|---|---|
| `errors`, `enums`, `auth`, `validation`, `routes`, `common`, `cli` | `resources/lang/{en,tr}/*.php` | `en`, `tr` (100% parity) |
| `vendor/example` | `extensions/example/resources/lang/{en,tr}/ext.php` | `en`, `tr` (100% parity) |

Supported locales: `en` (default, `Locale::EN`), `tr` (`Locale::TR`).

---

## 11. FileConfig Constants

| Constant | Resolves to |
|---|---|
| `APP`, `BIN`, `CONFIG`, `DATABASE`, `MIGRATIONS`, `SEEDERS`, `RESOURCES`, `LANG`, `VIEWS`, `THEMES`, `EXTENSIONS`, `ASSETS`, `ASSETS_SRC`, `ASSETS_DIST`, `PUBLIC_DIR`, `PUBLIC_ASSETS_DIST`, `STORAGE`, `STORAGE_LOGS`, `STORAGE_CACHE`, `STORAGE_CACHE_STORE`, `STORAGE_CACHE_TOOLS`, `STORAGE_UPLOADS`, `TESTS`, `DOCKER`, `DEPLOY`, `DEPLOY_HOSTING`, `DOCS`, `SECRETS`, `ENV_FILE` | Project-relative paths under `FileConfig::rootPath()` (supports `APP_BASE_PATH` override) |

---

## 12. Test Inventory

| Test | Type | Behavior covered |
|---|---|---|
| `Tests\Unit\Config\FileConfigTest` | Unit | Root and relative path resolution, `APP_BASE_PATH` override, allowed roots |
| `Tests\Unit\Config\FileLoaderAndConfigTest` | Unit | `FileLoader` path traversal blocking, `EnvironmentLoader` `.env` parsing/precedence, `ConfigRepository` typed access |
| `Tests\Unit\Kernel\ContainerTest` | Unit | PSR-11 autowiring, bindings, singletons, factories, tags, `call()`, circular detection |
| `Tests\Unit\Kernel\ApplicationAndErrorHandlerTest` | Unit | `Application::boot()`, `Logger` secret masking, `ErrorHandler` exception mapping |
| `Tests\Unit\Http\Psr7MessageAndRouterTest` | Unit | PSR-7/17 immutability, `Router` compilation/locking, `RequestDtoFactory` validation |
| `Tests\Unit\I18n\TranslatorAndLocaleTest` | Unit | Missing-key parity across locales, placeholders, unique route slugs, `LocaleResolver`, `LocalizedDate`, `Formatter` |
| `Tests\Unit\Support\SupportServicesAndSecurityTest` | Unit | `SupportRegistry`, `Sanitizer`, `Slugger`, `Seo`, `Uploader` security, `HttpClient` SSRF/DNS rebinding, `RedirectGuard` |
| `Tests\Unit\Security\SecurityCoreUnitTest` | Unit | `RedisCache` & `FileCache` isolation/TTL/atomic `incrementScoped`, `CacheDriver` binding, `SessionManager` strict mode/regeneration/timeouts, `CsrfGuard`, `AuthService` Argon2id/uniform errors, `PasswordResetService`, `EmailVerificationService`, `AuditLogger`, `RateLimiter` |
| `Tests\Unit\Hooks\HookDispatcherTest` | Unit | Action/filter priorities, failure isolation, extension listener removal, Twig `hook()` function rendering |
| `Tests\Unit\Assets\AssetLoaderTest` | Unit | Topological dependency sorting, SRI `sha384`, versioning, conditional loading, circular dependency detection |
| `Tests\Integration\Database\OrmAndMigrationsIntegrationTest` | Integration | Migrations up/down, seeders, chainable Entity API, soft deletes, optimistic lock, mass assignment, relations + N+1 query counter |
| `Tests\Integration\Extensions\ExtensionAndThemeLifecycleTest` | Integration | `ManifestValidator`, package SHA-256/HMAC verification, `ThemeManager` activation, `ExtensionManager` install/attach/detach/uninstall |
| `Tests\Integration\Console\ConsoleCommandsIntegrationTest` | Integration | CLI commands (`migrate`, `migrate:rollback`, `db:seed`, `cache:clear`, `route:list`, `assets:publish`, `extension:*`, `make:*` compliant scaffolding) |
| `Tests\Feature\Http\HttpPipelineFeatureTest` | Feature | Full HTTP pipeline (`/health`, 422 validation error, 404 localized error, middleware toggle) |
| `Tests\Feature\I18n\LocalizedViewFeatureTest` | Feature | Same page rendered in `en` and `tr` with localized slugs, locked route enforcement, Twig autoescape |
| `Tests\Feature\Security\SecurityPipelineFeatureTest` | Feature | Nonce-based CSP & security headers, session cookie, CSRF POST rejection, rate limit 429, `AuthController` routes |
| `Tests\Feature\Security\RbacAndIdorFeatureTest` | Feature | Default-deny RBAC, cached permissions & invalidation, privilege escalation prevention, `AuthorizationMiddleware`, object-level IDOR protection |
| `Tests\Feature\Extensions\ExtensionRuntimeBootFeatureTest` | Feature | `ExtensionRuntime::bootAttached()` in fresh container renders attached extension output without DB status writes; failing provider is isolated, flagged `FAILED`, and page renders; child theme activates at boot from `view.active_theme`, overrides parent view, and resolves theme translations |
| `Tests\Architecture\CodebaseArchitectureTest` | Architecture | `strict_types`, no comments, 300-line limit, no raw SQL/PDO, layer rules, `new RedisCache` restricted to provider, backed enums, middleware attributes, template/JS rules |

---

## 13. Architectural Decisions

| Date | Decision | Reason |
|---|---|---|
| 2026-10-24 | Framework is domain-agnostic; features ship as extensions | Keeps the core reusable for any product |
| 2026-10-24 | Layers: Controller, Service, Repository, Entity, View | Enforces separation of concerns |
| 2026-10-24 | Active-record style entities delegating to repositories | Required `->save()`, `->find()` chain with testable persistence |
| 2026-10-24 | Argon2id for password hashing | Current best practice |
| 2026-10-24 | PHP-FPM primary, managed SAPI + `.user.ini` on shared hosting | Closes PHP-CGI attack surface while supporting cPanel/Plesk/VPS |
| 2026-10-24 | Entity metadata through PHP attributes | Avoids docblocks under the no-comments rule |
| 2026-10-24 | Docker primary, `deploy/hosting/` secondary target with `.env` and `FileCache` | Enables identical codebase on Docker and shared/VPS hosting |
| 2026-10-24 | Pagebuilder and Menu are separate extensions; Pagebuilder requires Menu | Keeps the core domain-agnostic; menus reusable without the builder |
| 2026-10-24 | Components come from `theme.json` `components` via core `ThemeComponentRegistry` | Dynamic palette per theme with no theme names hardcoded |
| 2026-10-24 | Layout is a JSON node tree, one site-wide layout per page and locale, draft/published with versions | Admin-managed shared layout; rollback; no per-user layouts |
| 2026-10-24 | Missing components are flagged, kept, skipped at render | Theme switches never destroy content |
| 2026-10-24 | Form builder first, then drag and drop with vendored, pinned SortableJS (no hand-written native drag) | Nested, touch, and cross-list moves are what native HTML5 drag handles poorly; rules in `agent.md` §21.1 |
| 2026-10-24 | Slots render through `hook('layout.slot', {slot})`; no Twig function or `page.layout` filter | Core has no Twig function API for extensions; hook output is raw markup so listeners return Twig-rendered output only |
| 2026-10-24 | One shared tree per slot; `translatable` props hold per-locale values | Admin edits structure once; text is localized with default fallback |
| 2026-10-24 | Runtime bootstrap precedes the component contract (Phase 13) | `attach` only ran in the CLI; extensions never loaded on HTTP requests |
| 2026-10-24 | Extension tables, columns, permissions, routes, lang keys use extension-owned enums; trees stored as JSON in `longText` | Core enums stay domain-free; `TableBlueprint` lacked a long column |

---

## 14. Open Tasks

- Phase 13 Steps 13.4–13.6 and Phases 14–19 of `docs/ROADMAP.md` per `docs/PAGEBUILDER.md`.

---

## 15. Known Issues

- None.

---

## 16. Assumptions Log

- Supported locales set to `en` (default) and `tr` as shown in `docs/I18N.md`.
- Menu extension registers the `menu` component through `ThemeComponentRegistry`, so extensions may supply components besides themes; Pagebuilder supplies only structural primitives.
- Per-user layouts are excluded; the requested page ownership check is replaced by permission gating plus audit logging because layouts are shared site-wide.
- `PropType` drops `menu` and `image` for generic `choice` with option sources and `url`; the earlier §11 list was replaced.
- The vendored SortableJS needs an architecture-test exclusion limited to one directory (Phase 18).

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Complete Phases 0–12 (`v1.0.0`) bootstrap through release | `app/*`, `config/*`, `database/*`, `docker/*`, `resources/*`, `tests/*` | `3491372` |
| 2026-10-24 | Remove duplicate `docs/{MEMORY,README,CHANGELOG}.md` and record audit open tasks | `MEMORY.md`, `docs/*` | `8f73145` |
| 2026-10-24 | Wire real `ext-redis` (`SETEX`, `INCR`+`EXPIRE`) and multi-instance persistence into `RedisCache` | `app/Cache/RedisCache.php`, `app/Enums/ConfigKey.php`, `config/app.php`, `app/Kernel/Providers/SecurityServiceProvider.php`, `app/Middleware/LocaleMiddleware.php`, `composer.json`, `tests/Unit/Security/SecurityCoreUnitTest.php` | `5415ef1` |
| 2026-10-24 | Add `.dockerignore` and multi-stage `composer install --no-dev` in `docker/php/Dockerfile` | `.dockerignore`, `docker/php/Dockerfile`, `tests/Architecture/CodebaseArchitectureTest.php` | `01d05e6` |
| 2026-10-24 | Reject missing or default secrets (`app_key`, `db_password`, `redis_password`) in production boot | `app/Config/EnvironmentLoader.php`, `app/Config/ConfigRepository.php`, `app/Kernel/Providers/CoreServiceProvider.php`, `config/app.php`, `tests/Unit/Config/FileLoaderAndConfigTest.php` | `9f314da` |
| 2026-10-24 | Replace per-request `AuthService` constructor Argon2id hashing with precomputed constant dummy hash | `app/Services/AuthService.php` | `fdff1d1` |
| 2026-10-24 | Pin resolved IP via `CURLOPT_RESOLVE` and enforce 1 MB streaming response cap via `CURLOPT_WRITEFUNCTION` in `HttpClient` | `app/Support/HttpClient.php`, `tests/Unit/Support/SupportServicesAndSecurityTest.php` | `5a80d6c` |
| 2026-10-24 | Harden Docker stack: prod assets in nginx, `pm.max_children=6`, dev/prod OPcache split, nginx `limit_req`/`gzip`/`timeouts`, Redis `volatile-lru`, MariaDB `cap_drop`/`read_only` | `docker/*`, `docker-compose.yml`, `docker-compose.prod.yml` | `6cc49a1` |
| 2026-10-24 | Lazily persist sessions in `SessionManager` and emit `Set-Cookie` only when session is active | `app/Contracts/SessionInterface.php`, `app/Security/SessionManager.php`, `app/Middleware/SessionMiddleware.php`, `tests/Unit/Security/SecurityCoreUnitTest.php` | `32436ac` |
| 2026-10-24 | Enforce Host allow-list, conditional HSTS, trusted proxy `X-Forwarded-For`, auth rate limit bucket, and `Retry-After` on 429 | `app/Enums/ConfigKey.php`, `config/app.php`, `app/Exceptions/RateLimitException.php`, `app/Security/RateLimiter.php`, `app/Middleware/{RateLimit,ErrorHandling,SecurityHeaders}Middleware.php`, `tests/Feature/Security/SecurityPipelineFeatureTest.php` | `2e97f36` |
| 2026-10-24 | Add `AuthController`, `LoginRequest`/`AuthStatusResponse` DTOs, and localized `auth.register`, `auth.login`, `auth.logout` routes | `app/Controllers/AuthController.php`, `app/DTO/Request/{LoginRequest,RequestDtoFactory}.php`, `app/DTO/Response/{AuthStatusResponse,UserResponse}.php`, `app/Services/UserService.php`, `app/Enums/{RouteName,LangKey}.php`, `resources/lang/{en,tr}/routes.php`, `app/Kernel/Providers/HttpServiceProvider.php`, `tests/Feature/Security/SecurityPipelineFeatureTest.php` | `9db822d` |
| 2026-10-24 | Omit absolute filesystem path from `Uploader::store` return value | `app/Support/Uploader.php`, `tests/Unit/Support/SupportServicesAndSecurityTest.php` | `efe2ff5` |
| 2026-10-24 | Scope MariaDB `hasTable` to `DATABASE()`, append `InnoDB`/`utf8mb4` on table creation, support extension routes & prod cache in `TwigRenderer`, and add MariaDB/Redis services to CI | `app/Database/SchemaBuilder.php`, `app/View/TwigRenderer.php`, `.github/workflows/ci.yml`, `tests/*` | `af000b7` |
| 2026-10-24 | Remove unused `psr/cache` and `psr/event-dispatcher`, add MIT `LICENSE`, and configure `.github/dependabot.yml` | `composer.json`, `composer.lock`, `LICENSE`, `README.md`, `.github/dependabot.yml`, `tests/Architecture/CodebaseArchitectureTest.php` | `dd29c0a` |
| 2026-10-24 | Align governance rules (`agent.md`, `docs/SECURITY.md`, `docs/DOCKER.md`) for secondary non-Docker hosting target | `agent.md`, `docs/SECURITY.md`, `docs/DOCKER.md`, `MEMORY.md` | `144ba7c` |
| 2026-10-24 | Phase 1: Add `.env` parsing to `EnvironmentLoader`, `APP_BASE_PATH` support in `FileConfig`/`index.php`, and redirect tool caches to `storage/cache/tools` | `app/Config/{FileConfig,EnvironmentLoader}.php`, `public/index.php`, `bin/console`, `.php-cs-fixer.dist.php`, `phpunit.xml`, `tests/Unit/Config/*`, `MEMORY.md` | `0483fd9` |
| 2026-10-24 | Phase 2: Add `FileCache` (`flock`), `CacheDriver` enum, dynamic `SecurityServiceProvider` binding, remove 6 `new RedisCache()` defaults, and add architecture/unit tests | `app/Cache/FileCache.php`, `app/Enums/{CacheDriver,ConfigKey,LangKey}.php`, `app/Kernel/Providers/SecurityServiceProvider.php`, `app/{Security,Middleware,Services,Controllers,Console}/*`, `tests/*`, `MEMORY.md` | `7bd9e74` |
| 2026-10-24 | Phase 3: Add Apache/LiteSpeed `.htaccess`, PHP `.user.ini`, and VPS unix-socket Nginx configuration | `deploy/hosting/{htaccess.apache,user.ini,nginx.vps.conf}`, `public/{.htaccess,.user.ini}`, `tests/Architecture/CodebaseArchitectureTest.php`, `MEMORY.md` | `bcc6a33` |
| 2026-10-24 | Phase 4: Add `assets:publish` CLI command (`AssetsPublishCommand`), resolve published/theme/extension dist assets in `AssetLoader`, and ignore `/public/assets/dist` | `app/Console/Commands/AssetsPublishCommand.php`, `app/Console/ConsoleKernel.php`, `app/Assets/AssetLoader.php`, `app/Enums/{CommandName,LangKey}.php`, `resources/lang/{en,tr}/cli.php`, `.gitignore`, `tests/*`, `MEMORY.md` | `003588d` |
| 2026-10-24 | Phase 5: Add `deploy/hosting/build.sh` packager, update `.env.example` and `.github/workflows/ci.yml`, and write `docs/HOSTING.md` | `deploy/hosting/build.sh`, `.env.example`, `.github/workflows/ci.yml`, `docs/HOSTING.md`, `tests/Architecture/CodebaseArchitectureTest.php`, `MEMORY.md` | `aa82057` |
| 2026-10-24 | Phase 6: Skip `redis_password` secret enforcement when `CACHE_DRIVER=file` in production `EnvironmentLoader::secret` and complete full hosting verification | `app/Config/EnvironmentLoader.php`, `tests/Unit/Config/FileLoaderAndConfigTest.php`, `MEMORY.md` | `bb6ff63` |
| 2026-10-24 | Plan Menu and Pagebuilder: binding rules in `agent.md` §21.1, theme component contract in `docs/EXTENSIONS.md` §11, Phases 13–18 in `docs/ROADMAP.md` (docs only, no code) | `agent.md`, `docs/EXTENSIONS.md`, `docs/ROADMAP.md`, `MEMORY.md` | `95ebb70` |
| 2026-10-24 | Resolve plan contradictions against the code, finalize SortableJS rule, add detailed implementation plan `docs/PAGEBUILDER.md`, restructure roadmap into Phases 13–19 | `agent.md`, `docs/PAGEBUILDER.md`, `docs/EXTENSIONS.md`, `docs/ROADMAP.md`, `MEMORY.md` | `7357384` |
| 2026-10-24 | Phase 13.1: Extract `ExtensionRegistrar` from `ExtensionManager` and delegate manifest loading, `attach`, and `detach` registration | `app/Extensions/{ExtensionRegistrar,ExtensionManager}.php`, `app/Kernel/Providers/ViewServiceProvider.php`, `docs/ROADMAP.md`, `MEMORY.md` | `14b53b2` |
| 2026-10-24 | Phase 13.2: Add `ExtensionRuntime::bootAttached()` called during kernel boot with dependency sorting, failure isolation (`FAILED`), and feature test | `app/Extensions/{ExtensionRegistrar,ExtensionRuntime}.php`, `app/Kernel/{Application,Providers/ViewServiceProvider}.php`, `tests/Feature/Extensions/ExtensionRuntimeBootFeatureTest.php`, `docs/ROADMAP.md`, `MEMORY.md` | `32eacb5` |
| 2026-10-24 | Phase 13.3: Activate theme chain at boot from `ConfigKey::VIEW_ACTIVE_THEME`, remove duplicated single-dir logic in `TwigRenderer`, resolve theme translations | `app/View/TwigRenderer.php`, `app/Extensions/ThemeManager.php`, `app/I18n/Translator.php`, `app/Kernel/Providers/ViewServiceProvider.php`, `config/app.php`, `tests/Feature/Extensions/ExtensionRuntimeBootFeatureTest.php`, `docs/ROADMAP.md`, `MEMORY.md` | `HEAD` |
