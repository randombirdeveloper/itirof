# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Split into `docs/memory/*.md` once it exceeds 300 lines.

- **Last updated:** 2026-10-24
- **Current roadmap phase:** Phase 19 complete (`v1.1.0` — Phases 0–19 all complete)
- **Last commit:** `f8fe00c`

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
| `app/Extensions` | `ManifestValidator`, `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager`, `ThemeComponentRegistry`, `ExtensionRegistrar`, `ExtensionDependencyGuard`, `ExtensionRuntime`, `ExtensionManager` | active |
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
| `extensions/`, `themes/` | `extensions/example`, `extensions/menu`, `extensions/pagebuilder`, `themes/default` | active |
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
| Http, View, Assets, Hooks & Extensions | `Stream`, `Uri`, `UploadedFile`, `MessageTrait`, `Response`, `ServerRequest`, `HttpFactory`, `RouteDefinition`, `RouteMatch`, `Router`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder`, `Translator`, `LocaleResolver`, `TwigRenderer`, `AssetLoader`, `HookDispatcher`, `HookContext`, `ManifestValidator`, `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager`, `ThemeComponentRegistry`, `ExtensionRegistrar`, `ExtensionDependencyGuard`, `ExtensionRuntime`, `ExtensionManager` |
| Database | `ConnectionManager`, `QueryBuilder`, `TableBlueprint`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner` |
| Support & Security | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient`, `RedirectGuard`, `SessionManager`, `CsrfGuard`, `RateLimiter` |
| Controllers | `SystemController`, `UserController`, `AuthController`, `Extensions\Menu\Controllers\MenuAdminController`, `Extensions\Pagebuilder\Controllers\PagebuilderAdminController` |
| Services | `SystemStatusService`, `UserService`, `Authorizer`, `AuthService`, `PasswordResetService`, `EmailVerificationService`, `AuditLogger`, `Extensions\Menu\Services\{MenuTreeService,MenuTreeState,MenuTargetValidator,MenuOptionsSource,MenuRenderer,MenuAdminService}`, `Extensions\Pagebuilder\Services\{PagebuilderPrimitives,PropValueCoercer,NodeTreeValidator,NodeTreeMover,LayoutService,LayoutRenderer,MissingComponentReporter,LayoutEditorService}`, `Extensions\Pagebuilder\Listeners\LayoutSlotListener` |
| Repositories | `BaseRepository`, `UserRepository`, `RoleRepository`, `PermissionRepository`, `ExtensionRepository`, `Extensions\Menu\Repositories\{MenuRepository,MenuItemRepository,MenuItemTranslationRepository}`, `Extensions\Pagebuilder\Repositories\{LayoutRepository,LayoutVersionRepository}` |
| Entities | `BaseEntity`, `EntityRelationTrait`, `EntityQuery`, `EntityCollection`, `Relation`, `User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`, `ExtensionRecord`, `Extensions\Menu\Entities\{Menu,MenuItem,MenuItemTranslation}`, `Extensions\Pagebuilder\Entities\{Layout,LayoutVersion}` |
| DTOs & Mappers | `RequestDtoFactory`, `HealthCheckRequest`, `LoginRequest`, `RegisterUserRequest`, `ShowUserRequest`, `AuthStatusResponse`, `ErrorResponse`, `SystemStatusResponse`, `UserResponse`, `SystemStatusMapper`, `UserMapper`, `Extensions\Menu\DTO\Request\*`, `Extensions\Menu\DTO\Response\MenuAdminActionResponse`, `Extensions\Pagebuilder\DTO\Request\*`, `Extensions\Pagebuilder\DTO\Response\PagebuilderActionResponse` |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| `LangKey`, `TranslationParam`, `CommandName` | Translation keys (incl. component & dependency errors), placeholder parameter names, CLI command names | `Translator`, `ConsoleKernel`, Exceptions, Enums, Views |
| `ViewName`, `ViewKey`, `HookName`, `AllowedFileType`, `PropType` | View templates, context keys, hook points (`HookName::LAYOUT_SLOT`), upload MIME types, component prop types (`string`, `text`, `int`, `bool`, `enum`, `url`, `choice`) | `TwigRenderer`, `HookDispatcher`, `Uploader`, `ComponentManifestValidator`, `PropDefinition` |
| `CacheKey`, `CacheDriver`, `SessionKey`, `SecurityEvent`, `PermissionKey` | Cache scopes (incl. `CacheKey::COMPONENTS`), cache driver (`redis`, `file`), session keys, security audit events (incl. `SecurityEvent::EXTENSION_ACTION`), RBAC permission keys | `RedisCache`, `FileCache`, `SecurityServiceProvider`, `SessionManager`, `CsrfGuard`, `AuditLogger`, `AuthService`, `Authorizer` |
| `HttpStatus`, `HttpMethod`, `RouteName`, `RouteParam`, `MiddlewareName`, `MiddlewareGroup`, `RuleName` | HTTP and routing enums | `app/Http/*`, `app/Middleware/*`, `app/DTO/*` |
| `LogChannel`, `ConfigKey`, `Environment`, `Locale` | Kernel and config enums | `app/Logging/*`, `app/Config/*`, `app/Kernel/*` |
| `TableName`, `UserColumn`, `RoleColumn`, `PermissionColumn`, `PivotColumn`, `ExtensionColumn`, `ExtensionStatus`, `UserStatus`, `UserRelation`, `RoleRelation`, `RelationType`, `SortDirection`, `SqlOperator` | ORM, Extension, and Database enums | `app/Database/*`, `app/Entities/*`, `app/Repositories/*`, `app/Extensions/*` |
| `MenuTable`, `MenuColumn`, `MenuRelation`, `MenuTargetType`, `MenuOrientation`, `MenuMoveDirection`, `MenuPermission`, `MenuRoute`, `MenuLang`, `MenuHook`, `PagebuilderTable`, `PagebuilderColumn`, `PagebuilderRelation`, `PagebuilderPermission`, `PagebuilderRoute`, `PagebuilderLang`, `PagebuilderPrimitive` | Extension-owned enums for `extensions/menu` and `extensions/pagebuilder` | `extensions/menu/src/*`, `extensions/pagebuilder/src/*` |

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
| `Menu`, `MenuItem`, `MenuItemTranslation` | `MenuTable::{MENUS,MENU_ITEMS,MENU_ITEM_TRANSLATIONS}` | `items` (`hasMany`), `translations` (`hasMany`), `menu`/`parent`/`children` | Eager in 3 queries via `MenuItemRepository::findByMenuIdWithTranslations` |
| `Layout`, `LayoutVersion` | `PagebuilderTable::{LAYOUTS,LAYOUT_VERSIONS}` | `versions` (`hasMany`), `layout` (`belongsTo`) | Direct query / eager |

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
| `MenuRoute::ADMIN_*` (9 routes) | `/en/admin/menus*`, `/tr/yonetim/menuler*` | `null` | `MiddlewareGroup::WEB` (`menu.view` / `menu.manage`) | `MenuAdminController` |
| `PagebuilderRoute::ADMIN_*` (12 routes) | `/en/admin/pagebuilder*`, `/tr/yonetim/sayfa-olusturucu*` | `null` | `MiddlewareGroup::WEB` (`pagebuilder.view` / `pagebuilder.edit` / `pagebuilder.publish`) | `PagebuilderAdminController` |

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
| `themes/default` | Sample Theme (`vendor/default-theme`) | active | Provides standard layout hook points and `heading`, `text`, `button`, `card` components |
| `extensions/example` | Sample Extension (`vendor/example`) | available | Hooks `header.after` via `HeaderBadge` |
| `ExtensionRegistrar`, `ExtensionRuntime`, `ExtensionDependencyGuard` | Core (Phase 13) | active | Shared extension registration, runtime boot of `ATTACHED` extensions with failure isolation (`FAILED`), dependency enforcement on lifecycle actions |
| `PropType`, `PropDefinition`, `ComponentDefinition`, `ComponentManifestValidator`, `ThemeManager::activeComponents()`, `ThemeComponentRegistry` | Core (Phase 14) | active | Typed component schema, manifest validation, parent-to-child theme merging, extension component & option source registration |
| `extensions/menu` | Extension (`vendor/menu`, Phase 15) | active | Registers `menu` component, `menu.slugs` option source, `menu.render` hook, and 9 admin routes (`menu.view`, `menu.manage`) |
| `extensions/pagebuilder` | Extension (`vendor/pagebuilder`, Phases 16–18) | active | `dependencies: {"vendor/menu": "^1.0"}`; permissions `pagebuilder.view`, `pagebuilder.edit`, `pagebuilder.publish`; primitives `container`, `row`, `column`, `section`; hooks `layout.slot` via `LayoutSlotListener`; 12 admin routes |

---

## 10. i18n

| Key group | File | Locales complete |
|---|---|---|
| `errors`, `enums`, `auth`, `validation`, `routes`, `common`, `cli` | `resources/lang/{en,tr}/*.php` | `en`, `tr` (100% parity) |
| `vendor/example`, `vendor/menu`, `vendor/pagebuilder`, `vendor/default-theme` | `extensions/*/resources/lang/{en,tr}/ext.php`, `themes/default/lang/{en,tr}/theme.php` | `en`, `tr` (100% parity) |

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
| `Tests\Unit\Extensions\ComponentManifestValidatorTest` | Unit | `PropType`, `PropDefinition`, `ComponentDefinition` roundtrip, and `ComponentManifestValidator` rejection matrix |
| `Tests\Unit\Extensions\ThemeComponentRegistryTest` | Unit | `ThemeComponentRegistry` theme-over-extension precedence, collision warning, `CacheKey::COMPONENTS` caching, `removeByExtension`, rebuild after theme switch, and `PropOptionsSourceInterface` tagged/direct lookup |
| `Tests\Integration\Database\OrmAndMigrationsIntegrationTest` | Integration | Migrations up/down, seeders, chainable Entity API, soft deletes, optimistic lock, mass assignment, relations + N+1 query counter, `TableBlueprint::longText()` |
| `Tests\Integration\Extensions\ExtensionAndThemeLifecycleTest` | Integration | `ManifestValidator`, package SHA-256/HMAC verification, `ThemeManager` activation, `ExtensionManager` install/attach/detach/uninstall |
| `Tests\Integration\Extensions\ExtensionDependencyGuardIntegrationTest` | Integration | `ExtensionDependencyGuard` blocks install when dependency missing, blocks attach when dependency unattached, and blocks detach/uninstall while dependent is attached |
| `Tests\Integration\Extensions\ThemeComponentChainIntegrationTest` | Integration | `ThemeManager::activeComponents()` merges parent-to-child theme component chains with child precedence and cross-chain `accepts`; `themes/default` registers `heading`, `text`, `button`, `card` in `ThemeComponentRegistry` with `en`/`tr` labels |
| `Tests\Integration\Console\ConsoleCommandsIntegrationTest` | Integration | CLI commands (`migrate`, `migrate:rollback`, `db:seed`, `cache:clear`, `route:list`, `assets:publish`, `extension:*`, `make:*` compliant scaffolding) |
| `Tests\Feature\Http\HttpPipelineFeatureTest` | Feature | Full HTTP pipeline (`/health`, 422 validation error, 404 localized error, middleware toggle) |
| `Tests\Feature\I18n\LocalizedViewFeatureTest` | Feature | Same page rendered in `en` and `tr` with localized slugs, locked route enforcement, Twig autoescape |
| `Tests\Feature\Security\SecurityPipelineFeatureTest` | Feature | Nonce-based CSP & security headers, session cookie, CSRF POST rejection, rate limit 429, `AuthController` routes |
| `Tests\Feature\Security\RbacAndIdorFeatureTest` | Feature | Default-deny RBAC, cached permissions & invalidation, privilege escalation prevention, `AuthorizationMiddleware`, object-level IDOR protection |
| `Tests\Feature\Extensions\ExtensionRuntimeBootFeatureTest` | Feature | `ExtensionRuntime::bootAttached()` in fresh container renders attached extension output without DB status writes; failing provider is isolated, flagged `FAILED`, and page renders; child theme activates at boot from `view.active_theme`, overrides parent view, and resolves theme translations |
| `Tests\Feature\Extensions\ThemePaletteSwitchFeatureTest` | Feature | Switching between fixture themes `alpha` and `beta` changes `ThemeComponentRegistry` palette; detaching an extension unloads its registered components; `app/` contains no pagebuilder/menu domain code |
| `Extensions\Menu\Tests\Integration\MenuLifecycleIntegrationTest` | Integration | `extensions/menu` migration `up`/`down`, `install`/`attach`/`detach`/`uninstall` lifecycle without residue, and `MenuRepository`/`MenuItemRepository`/`MenuItemTranslationRepository` CRUD + 3-query eager loading |
| `Extensions\Menu\Tests\Unit\MenuTreeServiceTest` | Unit | `MenuTreeService` slug format/uniqueness, cycle detection, max depth 5 enforcement on create and subtree move, directional moves (`up`/`down`/`in`/`out`), and subtree deletion |
| `Extensions\Menu\Tests\Unit\MenuTargetValidatorTest` | Unit | `MenuTargetValidator` enforces existing route names, internal paths via `RedirectGuard`, and `https`-only external URLs with `rel="noopener noreferrer"` while rejecting `javascript:`, `data:`, `http://`, and `//` |
| `Extensions\Menu\Tests\Feature\MenuRenderFeatureTest` | Feature | `MenuRenderer`, `MenuOptionsSource`, and `components/menu.twig` render localized labels with `en` fallback, escape XSS payloads, emit `rel="noopener noreferrer"`, register `menu` component, and stay within the 3-query budget |
| `Extensions\Menu\Tests\Feature\MenuAdminFeatureTest` | Feature | Menu admin RBAC (`menu.view`/`menu.manage` 403 matrix), CSRF rejection, unknown-field 422 rejection, full form-based create/add/move/render workflow, audit logging, and clean detach |
| `Extensions\Pagebuilder\Tests\Integration\PagebuilderLifecycleIntegrationTest` | Integration | `extensions/pagebuilder` dependency enforcement on `vendor/menu`, migration `up`/`down`, `install`/`attach`/`detach`/`uninstall` without residue, and `LayoutRepository`/`LayoutVersionRepository` CRUD + optimistic lock |
| `Extensions\Pagebuilder\Tests\Unit\PagebuilderPrimitivesTest` | Unit | `PagebuilderPrimitives` (`container`, `row`, `column`, `section`) enum-only props, CSS class/tag whitelisting, registration on `boot`, and removal on `detach` |
| `Extensions\Pagebuilder\Tests\Unit\NodeTreeValidatorTest` | Unit | `NodeTreeValidator` and `PropValueCoercer` enforce node ID format/uniqueness, component existence, parent `accepts`, prop coercion across all `PropType`s, `en`/`tr` translatable locales, safe URLs, and 8-depth/300-node/512 KB limits |
| `Extensions\Pagebuilder\Tests\Unit\NodeTreeMoverTest` | Unit | `NodeTreeMover` pure operations (`insertNode`, `updateNodeProps`, `moveNode`, `duplicateSubtree`, `deleteNode`) with cycle and `accepts` enforcement |
| `Extensions\Pagebuilder\Tests\Integration\LayoutServiceIntegrationTest` | Integration | `LayoutService` slot validation/uniqueness, draft save with optimistic lock (`409` conflict), transactional publish + version pointer + cache invalidation, rollback restoring draft, and `EXTENSION_ACTION` audit logs |
| `Extensions\Pagebuilder\Tests\Feature\LayoutRenderFeatureTest` | Feature | `LayoutRenderer` and `LayoutSlotListener` on `layout.slot` enforce `<= 2` cold queries and `0` cached queries, escape XSS payloads in props, skip missing components with single warning log, and re-render on theme switch |
| `Extensions\Pagebuilder\Tests\Unit\MissingComponentReporterTest` | Unit | `MissingComponentReporter` identifies missing node IDs and unique missing component types across a nested tree |
| `Extensions\Pagebuilder\Tests\Feature\PagebuilderAdminFeatureTest` | Feature | Pagebuilder admin RBAC (`pagebuilder.view`/`edit`/`publish` 403 matrix), CSRF rejection, unknown-field 422 rejection, stale-version 409 conflict, prop form & locale tab rendering, draft preview isolation, `<= 4` editor query budget, and full form workflow |
| `Extensions\Pagebuilder\Tests\Feature\PagebuilderDndFeatureTest` | Feature | Extension JS asset publishing (`AssetsPublishCommand`), SRI `sha384` computation & script rendering (`sortable.min.js` + `LayoutDnd.js`), detach script cleanup, editor `data-*` & `aria-live` markup, and DnD JSON move endpoint (`200` reorder/reparent + `409` stale version) |
| `Tests\Architecture\CodebaseArchitectureTest` | Architecture | `strict_types`, no comments, 300-line limit, no raw SQL/PDO, layer rules, `new RedisCache` restricted to provider, backed enums, middleware attributes, template/JS rules (with narrow exclusion for `extensions/pagebuilder/assets/dist/vendor/`), `docs/EXTENSIONS.md` manifest schema parity |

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
| 2026-10-24 | Form builder first, then drag and drop with vendored, pinned SortableJS `1.15.6` (`sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU`, MIT notice in `extensions/pagebuilder/assets/dist/vendor/LICENSE.md`) | Nested, touch, and cross-list moves are what native HTML5 drag handles poorly; rules in `agent.md` §21.1 |
| 2026-10-24 | Slots render through `hook('layout.slot', {slot})`; no Twig function or `page.layout` filter | Core has no Twig function API for extensions; hook output is raw markup so listeners return Twig-rendered output only |
| 2026-10-24 | One shared tree per slot; `translatable` props hold per-locale values | Admin edits structure once; text is localized with default fallback |
| 2026-10-24 | Runtime bootstrap precedes the component contract (Phase 13) | `attach` only ran in the CLI; extensions never loaded on HTTP requests |
| 2026-10-24 | Extension tables, columns, permissions, routes, lang keys use extension-owned enums; trees stored as JSON in `longText` | Core enums stay domain-free; `TableBlueprint` lacked a long column |

---

## 14. Open Tasks

- None (Phases 0–19 all complete).

---

## 15. Known Issues

- None.

---

## 16. Assumptions, Security Audit & Manual DnD Checklist

- Supported locales set to `en` (default) and `tr` as shown in `docs/I18N.md`.
- Menu extension registers the `menu` component through `ThemeComponentRegistry`; Pagebuilder supplies only structural primitives.
- Per-user layouts are excluded; permission gating plus audit logging apply because layouts are shared site-wide.
- `PropType` uses generic `choice` with option sources and `url`.
- Vendored SortableJS `1.15.6` (`extensions/pagebuilder/assets/dist/vendor/sortable.min.js`, `sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU`) has a narrow exclusion in `CodebaseArchitectureTest` limited to `extensions/pagebuilder/assets/dist/vendor/`.
- Manual DnD checklist (`LayoutDnd.js`): (1) Pointer drag via `[data-pb-handle]` reorders siblings and reparents across nested `[data-pb-list]` containers; (2) Touch drag via SortableJS touch handlers moves items smoothly on mobile viewports; (3) Keyboard `Alt+ArrowUp`/`Alt+ArrowDown` reorders siblings and `Alt+ArrowLeft`/`Alt+ArrowRight` outdents/indents focused `[data-pb-node]` items while preserving visible focus (`tabindex="0"`); (4) `[data-pb-live]` (`aria-live="polite"`) announces `data-msg-moved` on `200` and restores DOM order + announces `data-msg-rejected` on `409`/`422`.
- Phase 19 `docs/SECURITY.md` & query budget verification: XSS blocked via Twig autoescape + zero `|raw` + enum class whitelists; CSRF enforced on all state-changing routes + `X-CSRF-Token` header; mass assignment blocked via `#[Fillable]` + strict Request DTOs; default-deny RBAC per route + `EXTENSION_ACTION` audit logs; URL/target validation blocks `javascript:`/`data:`/`//`; template traversal blocked in `ComponentManifestValidator`; tree/depth/byte limits + recursion guard enforced; optimistic lock (`409`) + DB transactions verified; query budgets verified (`<= 2` cold slot, `0` cached slot, `<= 3` cold menu, `<= 4` editor page); uninstall runs migration `down()` dropping extension tables.

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Complete Phases 0–12 (`v1.0.0`), security/performance hardening, and non-Docker hosting support (`FileCache`, `.env`, `assets:publish`, `deploy/hosting/*`) | `app/*`, `config/*`, `database/*`, `docker/*`, `deploy/hosting/*`, `resources/*`, `tests/*` | `3491372`..`bb6ff63` |
| 2026-10-24 | Plan Menu and Pagebuilder (`agent.md` §21.1, `docs/EXTENSIONS.md` §11, `docs/PAGEBUILDER.md`, `docs/ROADMAP.md` Phases 13–19) | `agent.md`, `docs/PAGEBUILDER.md`, `docs/EXTENSIONS.md`, `docs/ROADMAP.md`, `MEMORY.md` | `95ebb70`..`7357384` |
| 2026-10-24 | Phase 13 (Steps 13.1–13.6): Runtime bootstrap (`ExtensionRegistrar`, `ExtensionRuntime::bootAttached()`), theme chain activation at boot, `ExtensionDependencyGuard`, generic core enum/schema/i18n additions, and `docs/EXTENSIONS.md` sync | `app/*`, `config/app.php`, `resources/lang/*`, `docs/*`, `tests/*`, `MEMORY.md` | `14b53b2`..`c87690e` |
| 2026-10-24 | Phase 14 (Steps 14.1–14.6): Theme component contract (`PropType`, `PropDefinition`, `ComponentDefinition`, `ComponentManifestValidator`, `ThemeManager::activeComponents()`, `ThemeComponentRegistry`, `PropOptionsSourceInterface`, `themes/default` components, fixture themes `alpha`/`beta`) | `app/Enums/PropType.php`, `app/Contracts/{ThemeComponentRegistryInterface,PropOptionsSourceInterface}.php`, `app/Extensions/*`, `themes/default/*`, `tests/Fixtures/themes/{alpha,beta}/*`, `tests/*`, `docs/ROADMAP.md`, `MEMORY.md` | `a542f73`..`a14ea8c` |
| 2026-10-24 | Phase 15 (Steps 15.1–15.6): Complete `extensions/menu` (enums, migration, `en`/`tr` lang, entities, repositories, `MenuTreeService`/`MenuTreeState`, `MenuTargetValidator`, `MenuOptionsSource`, `MenuRenderer`, `components/menu.twig`, Admin DTOs/Service/Controller/Views/Routes, unit/integration/feature tests) | `extensions/menu/*`, `app/*`, `composer.json`, `phpstan.neon`, `.php-cs-fixer.dist.php`, `phpunit.xml`, `docs/ROADMAP.md`, `MEMORY.md` | `0d1404e`..`62dd1f2` |
| 2026-10-24 | Phase 16 (Steps 16.1–16.7): Complete `extensions/pagebuilder` backend (`pb_layouts`, `pb_layout_versions`, enums, `en`/`tr` lang, `PagebuilderPrimitives`, `PropValueCoercer`, `NodeTreeValidator`, `NodeTreeMover`, `LayoutService`, `LayoutRenderer`, `LayoutSlotListener`, `MissingComponentReporter`, and unit/integration/feature tests) | `extensions/pagebuilder/*`, `docs/ROADMAP.md`, `MEMORY.md` | `c5348ef`..`a0c3906` |
| 2026-10-24 | Phase 17 (Steps 17.1–17.5): Complete Pagebuilder Form Builder (12 admin routes, Request/Response DTOs, `LayoutEditorService`, `PagebuilderAdminController`, Twig prop-form & admin views, and `PagebuilderAdminFeatureTest`) | `extensions/pagebuilder/*`, `docs/ROADMAP.md`, `MEMORY.md` | `cef7307` |
| 2026-10-24 | Phase 18 (Steps 18.1–18.5): Vendored SortableJS `1.15.6` with MIT notice & SRI, `LayoutDnd.js` ES module with pointer/touch/keyboard moves & `aria-live` announcements, narrow vendor exclusion in `CodebaseArchitectureTest`, and `PagebuilderDndFeatureTest` | `extensions/pagebuilder/assets/dist/*`, `extensions/pagebuilder/{extension.json,src/PagebuilderProvider.php,resources/views/admin/pagebuilder_editor.twig,tests/Feature/PagebuilderDndFeatureTest.php}`, `tests/Architecture/CodebaseArchitectureTest.php`, `docs/ROADMAP.md`, `MEMORY.md` | `f8fe00c` |
| 2026-10-24 | Phase 19: Full `docs/SECURITY.md` hardening review, query budget & cache invalidation verification, uninstall documentation in `docs/EXTENSIONS.md`, `CHANGELOG.md` `v1.1.0` release notes, and `v1.1.0` tag | `CHANGELOG.md`, `docs/EXTENSIONS.md`, `docs/ROADMAP.md`, `MEMORY.md` | `HEAD` |
