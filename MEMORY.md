# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Detailed split sections live in `docs/memory/inventory.md` and `docs/memory/testing.md`.

- **Last updated:** 2026-10-25
- **Current roadmap phase:** Phase 30 complete (`v1.3.0` — Confession Dynamic Feed/Appeal Lookup, Admin Moderation Panel, and Ready-to-Attach `vendor/auth` Plugin)
- **Last commit:** `HEAD`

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
| PHPUnit | `12.5.40` | Unit, Integration, Feature, Architecture (`114` tests) |
| PHPStan | `2.3.1` | `level: max` |
| PHP-CS-Fixer | `v3.75.0` | `@PER-CS2.0` |

Root namespace: `App\` (PSR-4). Extension namespaces (`Extensions\*`) are registered dynamically by `ExtensionRegistrar` (and `tests/bootstrap.php` for test discovery), never hardcoded in `composer.json`.

---

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel` | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel`, `Providers/*` | active |
| `app/Console` | `ConsoleKernel`, `Commands/*`, `bin/console` | active |
| `app/Config` | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository` | active |
| `app/Contracts` | Layer and service interfaces | active |
| `app/Attributes` | `MiddlewareMeta`, `Rule`, `Table`, `Fillable`, `Hidden` | active |
| `app/Exceptions` | Typed exceptions carrying `LangKey` and `HttpStatus` | active |
| `app/Logging` | PSR-3 `Logger` and `LoggerFactory` with secret masking | active |
| `app/Http` | PSR-7/17 messages (`Message/*`), `Routing/*`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder` | active |
| `app/Database` | `ConnectionManager`, `QueryBuilder` (`whereCurrentDatabase`, `groupBy`, `countByGroup`), `TableBlueprint` (chainable `create()->...->build()`), `SchemaBuilder` (zero raw `SELECT`), `MigrationRunner`, `SeederRunner` | active |
| `app/I18n` | `Translator`, `LocaleResolver` | active |
| `app/View` | `TwigRenderer` (`t`, `route`, `csrf`, `asset`, `asset_styles`, `asset_scripts`, `hook`) | active |
| `app/Assets` | `AssetLoader` (supports `removeByPrefix()` on extension detach) | active |
| `app/Hooks` | `HookDispatcher`, `HookContext` | active |
| `app/Extensions` | `ManifestValidator`, `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager` (auto-registers theme `assets.css`/`assets.js`), `ThemeComponentRegistry`, `ExtensionRegistrar` (auto-registers/removes extension `components` & `assets`), `ExtensionDependencyGuard`, `ExtensionRuntime`, `ExtensionManager` | active |
| `app/Cache` | `RedisCache`, `FileCache` | active |
| `app/Support` | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader`, `Seo`, `Slugger`, `Formatter`, `HttpClient` | active |
| `app/Security` | `SessionManager`, `CsrfGuard`, `RateLimiter`, `RedirectGuard` | active |
| `app/Controllers`, `app/Services`, `app/Repositories`, `app/Entities`, `app/DTO`, `app/Mappers`, `app/Enums`, `app/Middleware` | Core HTTP/ORM/Security pipeline | active |
| `extensions/`, `themes/` | `extensions/example`, `extensions/auth`, `extensions/menu`, `extensions/pagebuilder`, `extensions/confession`, `themes/default` | active |
| `docs/memory/` | Split memory tables (`docs/memory/inventory.md`, `docs/memory/testing.md`, `docs/memory/decisions.md`) | active |

---

## 4–7. Layer, Enum, Entity & Route Inventory

See [`docs/memory/inventory.md`](docs/memory/inventory.md) for the full Layer Map (§4), Enum Inventory (§5), Entities and Tables (§6), and Routes (§7).

---

## 8. Middleware

`MiddlewareName::{ERROR_HANDLING(10), SECURITY_HEADERS(20), LOCALE(30), SESSION(40), RATE_LIMIT(50), CSRF(60), AUTHENTICATION(70), AUTHORIZATION(80), LOGGING(90)}` — all active.

---

## 9. Extensions, Themes, Hooks

| Item | Type | Status | Hook points or hooks used |
|---|---|---|---|
| `HookDispatcher` | Core Hook System | active | All `HookName` cases (`HookName::LAYOUT_SLOT`, `HookName::HEADER_AFTER`, `HookName::FOOTER_BEFORE`, etc.) |
| `themes/default` | Default Theme (`vendor/default-theme`) | active | 100% domain-agnostic layout hook points (`header.after`, `footer.before`, `layout.slot`), 9 modular CSS + 3 ES module JS via `ThemeManager` + `AssetLoader`, 8 generic Pagebuilder components |
| `extensions/example` | Sample Extension (`vendor/example`) | available | Hooks `header.after` via `HeaderBadge`; `ExampleItem` entity & `ExampleItemRepository` |
| `extensions/auth` | Auth Portal Plugin (`vendor/auth`, Phase 30) | available | Ready-to-attach authentication portal (`auth-card` component, 3 localized GET views + 6 POST endpoints wrapping `UserService`, `AuthServiceInterface`, `PasswordResetService`, `EmailVerificationService`) |
| `extensions/menu` | Extension (`vendor/menu`, Phase 15) | active | Registers `menu` component, `menu.slugs` option source, `menu.render` + `header.after` + `footer.before` hooks, and 9 admin routes |
| `extensions/pagebuilder` | Extension (`vendor/pagebuilder`, Phases 16–20) | active | `dependencies: {"vendor/menu": "^1.0"}`; primitives `container`, `row`, `column`, `section`; hooks `layout.slot` via `LayoutSlotListener` and filters component context via `PagebuilderHook::COMPONENT_DATA` |
| `extensions/confession` | Extension (`vendor/confession`, Phases 21–29) | active | `dependencies: {"vendor/menu": "^1.0", "vendor/pagebuilder": "^1.0"}`; 16 fluent `cf_*` tables + 16 entities + 16 repositories, 14 manifest components + 2 partials + 7 assets, dynamic feed (`?category=`, `?tag=`, `?page=`), view counter, collision-safe serials, appeal tracking lookup, and 5 permission-gated admin moderation routes |

---

## 10. i18n & 11. FileConfig Constants

- Supported locales: `en` (default, `Locale::EN`), `tr` (`Locale::TR`) with 100% key parity across core (`resources/lang/{en,tr}/*.php`), extensions (`extensions/*/resources/lang/{en,tr}/ext.php`), and themes (`themes/default/resources/lang/{en,tr}/theme.php`).
- `FileConfig` constants resolve project-relative paths under `FileConfig::rootPath()`, including `FileConfig::{UPLOAD_DIR, STORAGE_UPLOADS, SITE_URL, ASSETS_URL, UPLOADS_URL}`, paired with `ConfigKey::{SITE_URL, ASSETS_URL, UPLOADS_URL, UPLOAD_DIR}`.

---

## 12. Test Inventory

See [`docs/memory/testing.md`](docs/memory/testing.md) for the complete Unit, Integration, Feature, and Architecture test inventory (`114` tests, `380,018` assertions).

---

## 13. Architectural Decisions

See [`docs/memory/decisions.md`](docs/memory/decisions.md) for detailed architectural decisions.

---

## 14. Open Tasks

- None (`Phases 0–30` complete).

---

## 15. Known Issues

- None.

---

## 16. Assumptions & Security Notes

- Supported locales: `en` and `tr`.
- Strict CSP (`style-src 'self'; font-src 'self'; script-src 'self' 'nonce-...'`): all theme icons/fonts and styles are self-hosted and free of inline `style` attributes.

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Complete Phases 0–20 (`v1.0.0` core + `v1.1.0` Runtime Bootstrap, Theme Component Contract, Menu Extension, Pagebuilder Backend/Form/DnD/Hardening, Fluent `SchemaBuilder`, `ThemeManager` assets, `PagebuilderHook::COMPONENT_DATA`) | `app/*`, `extensions/{menu,pagebuilder}/*`, `themes/default/*`, `tests/*`, `docs/*` | `3491372`..`79ad342` |
| 2026-10-25 | Complete Phases 21–27 (`v1.2.0` `extensions/confession` + `v1.2.1` Strict Core & Default Theme Isolation + 100% ORM & Repository Enforcement) | `app/*`, `extensions/*`, `themes/default/*`, `tests/*`, `docs/*` | `ce232cf`..`6cc3cae` |
| 2026-10-25 | Complete Phases 28–30 (`v1.3.0`): Confession collision-safe serials, view counter, dynamic `?category=&tag=&page=` feed filtering, appeal tracking code lookup (`TRK-YYYY-XXXXXX`), `ConfessionAdminService`/`ConfessionAdminController` moderation panel (`confession.view`/`moderate`/`settings`) with `moderation.require_approval` workflow, and ready-to-attach `extensions/auth` (`vendor/auth`, status: `available`) portal plugin | `extensions/confession/*`, `extensions/auth/*`, `CHANGELOG.md`, `MEMORY.md`, `docs/*` | `1a96574`..`HEAD` |
| 2026-10-25 | Enforce mandatory global error handler (`ErrorHandlerInterface` / `ErrorHandler` + `ErrorHandlingMiddleware`) and zero hardcoded URLs/directories (`UPLOAD_DIR`, `SITE_URL`, `ASSETS_URL`, `UPLOADS_URL`) in `agent.md`, core/extension classes, and `IsolationAndOrmArchitectureTest` | `agent.md`, `app/*`, `config/app.php`, `.env.example`, `extensions/*`, `tests/*`, `MEMORY.md` | `5d94f58`..`a71b499` |
| 2026-10-25 | Add mandatory `agent.md` rules prohibiting Unicode/emoji icons in favor of standard Font Awesome (`fa-solid`, `fa-regular`, `fa-brands`) and prohibiting raw `<input>`, `<textarea>`, `<select>`, and `checkbox` tags in favor of centralized UI form components across all themes, extensions, and admin panels (§14, §22, §27, §28) | `agent.md`, `MEMORY.md` | `HEAD` |
