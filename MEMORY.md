# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Split into `docs/memory/*.md` once it exceeds 300 lines.

- **Last updated:** 2026-10-24
- **Current roadmap phase:** Completed (Phases 0–12 complete, `v1.0.0`)
- **Last commit:** `3491372`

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
| `app/Console` | `ConsoleKernel`, `Commands/*` (`MigrateCommand`, `MigrateRollbackCommand`, `SeedCommand`, `CacheClearCommand`, `RouteListCommand`, `ExtensionLifecycleCommand`, `MakeScaffoldCommand`), `bin/console` | active |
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
| `app/Extensions` | `ManifestValidator`, `ThemeManager`, `ExtensionManager` | active |
| `app/Cache` | `RedisCache` (PSR-16 with host/locale isolation) | active |
| `app/Support` | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient` | active |
| `app/Security` | `SessionManager`, `CsrfGuard`, `RateLimiter`, `RedirectGuard` | active |
| `app/Controllers` | `SystemController`, `UserController` | active |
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
| `storage/`, `tests/`, `docker/`, `public/` | Storage, tests, containers, front controller | active |

---

## 4. Layer Map

| Layer | Classes |
|---|---|
| Kernel & Console | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `ConsoleKernel`, `Commands/*`, `CoreServiceProvider`, `HttpServiceProvider`, `DatabaseServiceProvider`, `ViewServiceProvider`, `SupportServiceProvider`, `SecurityServiceProvider` |
| Config & Cache | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository`, `RedisCache` |
| Http, View, Assets, Hooks & Extensions | `Stream`, `Uri`, `UploadedFile`, `MessageTrait`, `Response`, `ServerRequest`, `HttpFactory`, `RouteDefinition`, `RouteMatch`, `Router`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder`, `Translator`, `LocaleResolver`, `TwigRenderer`, `AssetLoader`, `HookDispatcher`, `HookContext`, `ManifestValidator`, `ThemeManager`, `ExtensionManager` |
| Database | `ConnectionManager`, `QueryBuilder`, `TableBlueprint`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner` |
| Support & Security | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient`, `RedirectGuard`, `SessionManager`, `CsrfGuard`, `RateLimiter` |
| Controllers | `SystemController`, `UserController` |
| Services | `SystemStatusService`, `UserService`, `Authorizer`, `AuthService`, `PasswordResetService`, `EmailVerificationService`, `AuditLogger` |
| Repositories | `BaseRepository`, `UserRepository`, `RoleRepository`, `PermissionRepository`, `ExtensionRepository` |
| Entities | `BaseEntity`, `EntityRelationTrait`, `EntityQuery`, `EntityCollection`, `Relation`, `User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`, `ExtensionRecord` |
| DTOs & Mappers | `RequestDtoFactory`, `HealthCheckRequest`, `RegisterUserRequest`, `ShowUserRequest`, `ErrorResponse`, `SystemStatusResponse`, `UserResponse`, `SystemStatusMapper`, `UserMapper` |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| `LangKey`, `TranslationParam`, `CommandName` | Translation keys, placeholder parameter names, CLI command names | `Translator`, `ConsoleKernel`, Exceptions, Enums, Views |
| `ViewName`, `ViewKey`, `HookName`, `AllowedFileType` | View templates, context keys, hook points, upload MIME types | `TwigRenderer`, `HookDispatcher`, `Uploader` |
| `CacheKey`, `SessionKey`, `SecurityEvent`, `PermissionKey` | Cache scopes, session keys, security audit events, RBAC permission keys | `RedisCache`, `SessionManager`, `CsrfGuard`, `AuditLogger`, `AuthService`, `Authorizer` |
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
| `APP`, `BIN`, `CONFIG`, `DATABASE`, `MIGRATIONS`, `SEEDERS`, `RESOURCES`, `LANG`, `VIEWS`, `THEMES`, `EXTENSIONS`, `ASSETS`, `ASSETS_SRC`, `ASSETS_DIST`, `PUBLIC_DIR`, `STORAGE`, `STORAGE_LOGS`, `STORAGE_CACHE`, `STORAGE_UPLOADS`, `TESTS`, `DOCKER`, `DOCS`, `SECRETS` | Project-relative paths under `FileConfig::rootPath()` |

---

## 12. Test Inventory

| Test | Type | Behavior covered |
|---|---|---|
| `Tests\Unit\Config\FileConfigTest` | Unit | Root and relative path resolution, allowed roots |
| `Tests\Unit\Config\FileLoaderAndConfigTest` | Unit | `FileLoader` path traversal blocking, `ConfigRepository` typed access |
| `Tests\Unit\Kernel\ContainerTest` | Unit | PSR-11 autowiring, bindings, singletons, factories, tags, `call()`, circular detection |
| `Tests\Unit\Kernel\ApplicationAndErrorHandlerTest` | Unit | `Application::boot()`, `Logger` secret masking, `ErrorHandler` exception mapping |
| `Tests\Unit\Http\Psr7MessageAndRouterTest` | Unit | PSR-7/17 immutability, `Router` compilation/locking, `RequestDtoFactory` validation |
| `Tests\Unit\I18n\TranslatorAndLocaleTest` | Unit | Missing-key parity across locales, placeholders, unique route slugs, `LocaleResolver`, `LocalizedDate`, `Formatter` |
| `Tests\Unit\Support\SupportServicesAndSecurityTest` | Unit | `SupportRegistry`, `Sanitizer`, `Slugger`, `Seo`, `Uploader` security, `HttpClient` SSRF/DNS rebinding, `RedirectGuard` |
| `Tests\Unit\Security\SecurityCoreUnitTest` | Unit | `RedisCache` isolation, `SessionManager` strict mode/regeneration/timeouts, `CsrfGuard`, `AuthService` Argon2id/uniform errors, `PasswordResetService`, `EmailVerificationService`, `AuditLogger`, `RateLimiter` |
| `Tests\Unit\Hooks\HookDispatcherTest` | Unit | Action/filter priorities, failure isolation, extension listener removal, Twig `hook()` function rendering |
| `Tests\Unit\Assets\AssetLoaderTest` | Unit | Topological dependency sorting, SRI `sha384`, versioning, conditional loading, circular dependency detection |
| `Tests\Integration\Database\OrmAndMigrationsIntegrationTest` | Integration | Migrations up/down, seeders, chainable Entity API, soft deletes, optimistic lock, mass assignment, relations + N+1 query counter |
| `Tests\Integration\Extensions\ExtensionAndThemeLifecycleTest` | Integration | `ManifestValidator`, package SHA-256/HMAC verification, `ThemeManager` activation, `ExtensionManager` install/attach/detach/uninstall |
| `Tests\Integration\Console\ConsoleCommandsIntegrationTest` | Integration | CLI commands (`migrate`, `migrate:rollback`, `db:seed`, `cache:clear`, `route:list`, `extension:*`, `make:*` compliant scaffolding) |
| `Tests\Feature\Http\HttpPipelineFeatureTest` | Feature | Full HTTP pipeline (`/health`, 422 validation error, 404 localized error, middleware toggle) |
| `Tests\Feature\I18n\LocalizedViewFeatureTest` | Feature | Same page rendered in `en` and `tr` with localized slugs, locked route enforcement, Twig autoescape |
| `Tests\Feature\Security\SecurityPipelineFeatureTest` | Feature | Nonce-based CSP & security headers, session cookie, CSRF POST rejection, rate limit 429 enforcement |
| `Tests\Feature\Security\RbacAndIdorFeatureTest` | Feature | Default-deny RBAC, cached permissions & invalidation, privilege escalation prevention, `AuthorizationMiddleware`, object-level IDOR protection |
| `Tests\Architecture\CodebaseArchitectureTest` | Architecture | `strict_types`, no comments, 300-line limit, no raw SQL/PDO, layer rules, backed enums, middleware attributes, template/JS rules |

---

## 13. Architectural Decisions

| Date | Decision | Reason |
|---|---|---|
| 2026-10-24 | Framework is domain-agnostic; features ship as extensions | Keeps the core reusable for any product |
| 2026-10-24 | Layers: Controller, Service, Repository, Entity, View | Enforces separation of concerns |
| 2026-10-24 | Active-record style entities delegating to repositories | Required `->save()`, `->find()` chain with testable persistence |
| 2026-10-24 | Argon2id for password hashing | Current best practice |
| 2026-10-24 | PHP-FPM only, hardened `php.ini` | Closes PHP-CGI and web shell attack surface |
| 2026-10-24 | Entity metadata through PHP attributes | Avoids docblocks under the no-comments rule |

---

## 14. Open Tasks

None — all Roadmap Phases 0–12 complete (`v1.0.0`).

---

## 15. Known Issues

None.

---

## 16. Assumptions Log

- Supported locales set to `en` (default) and `tr` as shown in `docs/I18N.md`.

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Initialize git, `.gitignore`, `.editorconfig`, root docs, and enrich `docs/ROADMAP.md` | `.gitignore`, `.editorconfig`, `MEMORY.md`, `README.md`, `CHANGELOG.md`, `docs/*`, `storage/*` | `e5f7b7c` |
| 2026-10-24 | Complete Phase 0 bootstrap | `composer.json`, `docker/*`, `phpstan.neon`, `.php-cs-fixer.dist.php`, `phpunit.xml`, `app/Config/FileConfig.php`, `tests/*` | `3a15bca` |
| 2026-10-24 | Complete Phase 1 Kernel | `app/Kernel/*`, `app/Config/*`, `app/Contracts/*`, `app/Enums/*`, `app/Exceptions/*`, `app/Logging/*`, `config/app.php`, `tests/Unit/*` | `0421254` |
| 2026-10-24 | Complete Phase 2 HTTP Foundation | `app/Http/*`, `app/Middleware/*`, `app/DTO/*`, `app/Mappers/*`, `app/Controllers/*`, `app/Services/*`, `public/index.php`, `tests/*` | `5a94d03` |
| 2026-10-24 | Complete Phase 3 Database and ORM | `app/Database/*`, `app/Entities/*`, `app/Repositories/*`, `database/*`, `tests/Integration/Database/*` | `0feb202` |
| 2026-10-24 | Complete Phase 4 i18n and View | `app/I18n/*`, `app/View/*`, `app/Support/*`, `resources/lang/*`, `resources/views/*`, `tests/*` | `6bc9eea` |
| 2026-10-24 | Complete Phase 5 Support Services | `app/Support/*`, `app/Security/RedirectGuard.php`, `app/Contracts/*`, `tests/Unit/Support/*` | `a6702d7` |
| 2026-10-24 | Complete Phase 6 Security Core | `app/Cache/*`, `app/Security/*`, `app/Services/*`, `app/Middleware/*`, `tests/*` | `dde614d` |
| 2026-10-24 | Complete Phase 7 RBAC | `app/Services/*`, `app/Controllers/*`, `app/DTO/*`, `app/Mappers/*`, `app/Middleware/*`, `tests/Feature/Security/*` | `6028e27` |
| 2026-10-24 | Complete Phase 8 Hook System | `app/Hooks/*`, `app/Enums/HookName.php`, `app/Contracts/*`, `app/Kernel/Providers/ViewServiceProvider.php`, `tests/Unit/Hooks/*` | `5c5e97b` |
| 2026-10-24 | Complete Phase 9 Extension and Theme Engine | `app/Extensions/*`, `app/Entities/ExtensionRecord.php`, `app/Repositories/ExtensionRepository.php`, `themes/default/*`, `extensions/example/*`, `tests/Integration/Extensions/*` | `aa625af` |
| 2026-10-24 | Complete Phase 10 Asset Loader | `app/Assets/*`, `assets/src/*`, `assets/dist/*`, `tests/Unit/Assets/*` | `af5a050` |
| 2026-10-24 | Complete Phase 11 CLI and Scaffolding | `app/Console/*`, `bin/console`, `tests/Integration/Console/*` | `3491372` |
| 2026-10-24 | Complete Phase 12 Hardening and First Release (`v1.0.0`): full `docs/SECURITY.md` pass, dependency audit, documentation sync, and `v1.0.0` release tag | `CHANGELOG.md`, `README.md`, `MEMORY.md`, `docs/*` | `v1.0.0` |
