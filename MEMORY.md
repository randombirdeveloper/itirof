# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Detailed split sections live in `docs/memory/inventory.md` and `docs/memory/testing.md`.

- **Last updated:** 2026-10-25
- **Current roadmap phase:** Phase 56 complete (`v1.8.0` — Core `SiteContext` multisite infrastructure + 5 new extensions `wordfilter`, `aimoderation`, `report`, `ship`, and `franchise` implemented and verified)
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
| PHPUnit | `12.5.40` | Unit, Integration, Feature, Architecture (`141` tests, `575,123` assertions) |
| PHPStan | `2.3.1` | `level: max` |
| PHP-CS-Fixer | `v3.75.0` | `@PER-CS2.0` |

Root namespace: `App\` (PSR-4). Extension namespaces (`Extensions\*`) are registered dynamically by `ExtensionRegistrar` (and `tests/bootstrap.php` for test discovery), never hardcoded in `composer.json`.

---

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel` | `Application`, `Container`, `ProviderRegistry`, `ErrorHandler`, `HttpKernel` (`HookName::SITE_RESOLVE`), `Providers/*` | active |
| `app/Console` | `ConsoleKernel`, `Commands/*`, `bin/console` | active |
| `app/Config` | `FileConfig`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository` | active |
| `app/Contracts` | Layer and service interfaces (including `AdminNavigationRegistryInterface`, `AdminSidebarRendererInterface`, `ContentScreenerInterface`, `SiteContextInterface`) | active |
| `app/Attributes` | `MiddlewareMeta`, `Rule`, `Table`, `Fillable`, `Hidden` | active |
| `app/Exceptions` | Typed exceptions carrying `LangKey` and `HttpStatus` | active |
| `app/Logging` | PSR-3 `Logger` and `LoggerFactory` with secret masking | active |
| `app/Http` | PSR-7/17 messages (`Message/*`), `Routing/*`, `MiddlewarePipeline`, `MiddlewareRegistry`, `JsonResponder` | active |
| `app/Database` | `ConnectionManager` (table prefixing via `SiteContextInterface`), `QueryBuilder` (`whereCurrentDatabase`, `groupBy`, `countByGroup`), `TableBlueprint` (chainable `create()->...->build()`), `SchemaBuilder` (zero raw `SELECT`, `SiteContextInterface`-aware), `MigrationRunner`, `SeederRunner` | active |
| `app/I18n` | `Translator`, `LocaleResolver` | active |
| `app/View` | `TwigRenderer` (`t`, `route`, `csrf`, `asset`, `asset_styles`, `asset_scripts`, `hook`, `admin_sidebar`, `ui_input`, `ui_textarea`, `ui_select`, `ui_checkbox`, `ui_button`), `Admin\AdminSidebarRenderer` | active |
| `app/Assets` | `AssetLoader` (supports `removeByPrefix()` on extension detach) | active |
| `app/Hooks` | `HookDispatcher`, `HookContext` | active |
| `app/Extensions` | `ManifestValidator` (`scope: platform|site`), `ComponentManifestValidator`, `ComponentDefinition`, `PropDefinition`, `ThemeManager` (`activate`, `activateAdmin`, `discoverThemes`), `ThemeComponentRegistry`, `AdminNavItem`, `AdminNavigationRegistry`, `ExtensionRegistrar`, `ExtensionDependencyGuard`, `ExtensionRuntime` (two-stage boot), `ExtensionManager` | active |
| `app/Cache` | `RedisCache`, `FileCache` (`SiteContextInterface::cacheNamespace()` scoped) | active |
| `app/Support` | `SupportRegistry`, `Sanitizer`, `LocalizedDate`, `Uploader` (`SiteContextInterface::uploadSubdir()`), `Seo`, `Slugger`, `Formatter`, `HttpClient` (`get`, `postJson`, `allowHost`), `SiteContext` | active |
| `app/Security` | `SessionManager`, `CsrfGuard`, `RateLimiter`, `RedirectGuard` | active |
| `app/Controllers`, `app/Services`, `app/Repositories`, `app/Entities`, `app/DTO`, `app/Mappers`, `app/Enums`, `app/Middleware` | Core HTTP/ORM/Security/Admin pipeline (`AdminDashboardController`, `AdminExtensionController`, `AdminThemeController`, `AdminAccessController`, `AdminDashboardService`, `AdminAccessService`, `ContentScreener`) | active |
| `extensions/`, `themes/` | `extensions/{example,auth,menu,pagebuilder,confession,poll,announcement,wordfilter,aimoderation,report,ship,franchise}`, `themes/{default,admin-default,admin-ocean}` | active |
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
| `HookDispatcher` | Core Hook System | active | All `HookName` cases (`HookName::LAYOUT_SLOT`, `HookName::HEADER_AFTER`, `HookName::FOOTER_BEFORE`, `HookName::CONTENT_SCREEN`, `HookName::SITE_RESOLVE`, etc.) |
| `themes/default` | Default Public Theme (`vendor/default-theme`) | active | 100% domain-agnostic layout hook points (`header.after`, `footer.before`, `layout.slot`), self-hosted Font Awesome 6 Free webfonts, 10 modular CSS (including `ui-controls.css`) + 6 ES module JS (`ThemeToggle`, `WidgetTabs`, `DialogModal`, `UiSelect`, `UiInput`, `UiTextarea`), 8 generic Pagebuilder components |
| `themes/admin-default` | Default Admin Theme (`vendor/admin-default-theme`, Phases 32–33) | active | `"parent": "default"`, inherits `tokens.css`/`base.css`/`icons.css`/`ui-controls.css` + `ThemeToggle.js`/`UiSelect.js`/`UiInput.js`/`UiTextarea.js` for 100% visual & color parity, 3 modular admin CSS + `AdminSidebar.js` (3-state `expanded`/`icons`/`collapsed`), 16 `components/admin/*.twig` + 6 core `admin/*.twig` views |
| `themes/admin-ocean` | Secondary Admin Theme (`vendor/admin-ocean-theme`, Phase 35) | available | `"parent": "admin-default"`, custom ocean header/topbar override (`views/components/admin/topbar.twig`, `admin-ocean.css`) proving unlimited pluggable admin themes via `ConfigKey::VIEW_ADMIN_THEME` |
| `extensions/example` | Sample Extension (`vendor/example`) | available | Hooks `header.after` via `HeaderBadge`; `ExampleItem` entity & `ExampleItemRepository` |
| `extensions/auth` | Auth Portal Plugin (`vendor/auth`, Phase 30) | available | Ready-to-attach authentication portal (`auth-card` component, 3 localized GET views + 6 POST endpoints wrapping `UserService`, `AuthServiceInterface`, `PasswordResetService`, `EmailVerificationService`) |
| `extensions/menu` | Extension (`vendor/menu`, Phases 15 & 34) | active | Registers `menu` component, `menu.slugs` option source, `menu.render` + `header.after` + `footer.before` hooks, 9 admin child routes (`MenuRoute::ADMIN_*`), and `AdminNavItem` (`ext.menu`) |
| `extensions/pagebuilder` | Extension (`vendor/pagebuilder`, Phases 16–20 & 34) | active | `dependencies: {"vendor/menu": "^1.0"}`; primitives `container`, `row`, `column`, `section`; `LayoutService::ensureSlotNode()`; hooks `layout.slot`, 12 admin child routes (`PagebuilderRoute::ADMIN_*`), and `AdminNavItem` (`ext.pagebuilder`) |
| `extensions/confession` | Extension (`vendor/confession`, Phases 21–29, 34, 41 & 46) | active | `dependencies: {"vendor/menu": "^1.0", "vendor/pagebuilder": "^1.0"}`; 16 fluent `cf_*` tables + 16 entities + 16 repositories, `ContentScreenerInterface` integration, action/report hooks (`confession.card.actions`, `confession.detail.actions`, `comment.item.actions`, `ConfessionReportTargetListener`), 5 admin child routes (`ConfessionRoute::ADMIN_*`), and `AdminNavItem` (`ext.confession`) |
| `extensions/poll` | Extension (`vendor/poll`, Phase 42) | active | `dependencies: {"vendor/pagebuilder": "^1.0"}`; 5 fluent `pl_*` tables + 5 entities + 5 repositories, Pagebuilder components `sidebar-poll-card` & `forum-poll-board`, confession composer/card/detail poll hooks, `POST /tr/anketler/oy-ver` voting endpoint, 4 admin child routes (`PollRoute::ADMIN_*`), and `AdminNavItem` (`ext.poll`) |
| `extensions/announcement` | Extension (`vendor/announcement`, Phase 43) | active | `dependencies: {"vendor/pagebuilder": "^1.0"}`; 2 fluent `an_*` tables + 2 entities + 2 repositories, Pagebuilder components `announcement-banner` & `sidebar-announcement-card`, 4 admin child routes (`AnnouncementRoute::ADMIN_*`), and `AdminNavItem` (`ext.announcement`) |
| `extensions/wordfilter` | Extension (`vendor/wordfilter`, Phase 47) | active | 3 fluent `wf_*` tables + 3 entities + 3 repositories, Turkish/leet/separator `TermNormalizer`, `HookName::CONTENT_SCREEN` priority `10` listener (`WordfilterScreenListener`), 5 admin child routes (`WordfilterRoute::ADMIN_*`), and `AdminNavItem` (`ext.wordfilter`) |
| `extensions/aimoderation` | Extension (`vendor/aimoderation`, Phase 48) | active | 3 fluent `am_*` tables + 3 entities + 3 repositories, 6 AI providers (`DeepSeek`, `OpenAI`, `xAI Grok`, `Mistral`, `Anthropic Claude`, `Google Gemini`), env-only API keys (`AI_MODERATION_*_API_KEY`), verdict caching, daily cap & failure policy, `HookName::CONTENT_SCREEN` priority `50` listener (`AimoderationScreenListener`), 3 admin child routes (`AimoderationRoute::ADMIN_*`), and `AdminNavItem` (`ext.aimoderation`) |
| `extensions/report` | Extension (`vendor/report`, Phase 49) | active | 5 fluent `rp_*` tables + 5 entities + 5 repositories, decoupled `report.target.resolve`/`report.target.moderate` filter hooks, action button & modal (`ReportActionHookListener`, `ReportModalHookListener`, `ReportDialog.js`), auto-hide threshold, public `ReportRoute::SUBMIT`, 6 admin child routes (`ReportRoute::ADMIN_*`), and `AdminNavItem` (`ext.report`) |
| `extensions/ship` | Extension (`vendor/ship`, Phase 50) | active | `dependencies: {"vendor/pagebuilder": "^1.0"}`; 4 fluent `sh_*` tables + 4 entities + 4 repositories, 1,000 popular male + 1,000 popular female curated first-name catalogs (surnames & free-text forbidden), Pagebuilder components `ship-board` & `sidebar-ship-card`, `ShipActions.js`, `ShipReportTargetListener`, 3 public routes (`ShipRoute::{INDEX,CREATE,VOTE}`), 4 admin child routes (`ShipRoute::ADMIN_*`), and `AdminNavItem` (`ext.ship`) |
| `extensions/franchise` | Platform Extension (`vendor/franchise`, Phases 53–56, `"scope": "platform"`) | active | 4 unprefixed `fr_*` global tables (`fr_sites`, `fr_applications`, `fr_tokens`, `fr_settings`) + 4 entities + 4 repositories, `SiteResolveListener` (`HookName::SITE_RESOLVE`), `FranchiseHeaderListener` (`HookName::HEADER_AFTER`), `FranchiseProvisioner` (isolated `s{id}_` table prefix migrations + seeding + owner provisioning), `general_hub` vs `directory_only` setup wizard, master suspend (`503`)/close (`410`)/edit & 60s single-use SSO, 3 public routes (`FranchiseRoute::{DIRECTORY,APPLY,SSO_CONSUME}`), 7 admin child routes (`FranchiseRoute::ADMIN_*`), and `AdminNavItem` (`ext.franchise`) |

---

## 10. i18n & 11. FileConfig Constants

- Supported locales: `en` (default, `Locale::EN`), `tr` (`Locale::TR`) with 100% key parity across core (`resources/lang/{en,tr}/*.php`), extensions (`extensions/*/resources/lang/{en,tr}/{ext,routes}.php`), and themes (`themes/{default,admin-default,admin-ocean}/resources/lang/{en,tr}/theme.php`). Route slugs live exclusively in dedicated `routes.php` files (`resources/lang/{en,tr}/routes.php` and `extensions/*/resources/lang/{en,tr}/routes.php`).
- `FileConfig` constants resolve project-relative paths under `FileConfig::rootPath()`, including `FileConfig::{UPLOAD_DIR, STORAGE_UPLOADS, ADMIN_DIR, SITE_URL, ASSETS_URL, UPLOADS_URL}`, paired with `ConfigKey::{SITE_URL, ASSETS_URL, UPLOADS_URL, UPLOAD_DIR, ADMIN_DIR, TRUSTED_HOSTS, VIEW_ADMIN_THEME}`. All admin routes are registered with `isAdmin: true` and `pageName` as children of `FileConfig::ADMIN_DIR` (`LangKey::ROUTE_ADMIN`).

---

## 12. Test Inventory

See [`docs/memory/testing.md`](docs/memory/testing.md) for the complete Unit, Integration, Feature, and Architecture test inventory (`139` tests, `571,710` assertions).

---

## 13. Architectural Decisions

See [`docs/memory/decisions.md`](docs/memory/decisions.md) for detailed architectural decisions.

---

## 14. Open Tasks

None — all planned phases (Phases 0–56, `v1.8.0`) are complete.

---

## 15. Known Issues

- None.

---

## 16. Assumptions & Security Notes

- Supported locales: `en` and `tr`.
- Strict CSP (`style-src 'self'; font-src 'self'; script-src 'self' 'nonce-...'`): all theme icons/fonts and styles are self-hosted and free of inline `style` attributes, `<style>` tags, inline `<script>` blocks, and `on*` event attributes; dynamic values pass exclusively via `data-*` (`dataset`).

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Complete Phases 0–20 (`v1.0.0` core + `v1.1.0` Runtime Bootstrap, Theme Component Contract, Menu Extension, Pagebuilder Backend/Form/DnD/Hardening, Fluent `SchemaBuilder`, `ThemeManager` assets, `PagebuilderHook::COMPONENT_DATA`) | `app/*`, `extensions/{menu,pagebuilder}/*`, `themes/default/*`, `tests/*`, `docs/*` | `3491372`..`79ad342` |
| 2026-10-25 | Complete Phases 21–27 (`v1.2.0` `extensions/confession` + `v1.2.1` Strict Core & Default Theme Isolation + 100% ORM & Repository Enforcement) | `app/*`, `extensions/*`, `themes/default/*`, `tests/*`, `docs/*` | `ce232cf`..`6cc3cae` |
| 2026-10-25 | Complete Phases 28–30 (`v1.3.0`): Confession collision-safe serials, view counter, dynamic `?category=&tag=&page=` feed filtering, appeal tracking code lookup (`TRK-YYYY-XXXXXX`), `ConfessionAdminService`/`ConfessionAdminController` moderation panel (`confession.view`/`moderate`/`settings`), and ready-to-attach `extensions/auth` (`vendor/auth`) portal plugin | `extensions/confession/*`, `extensions/auth/*`, `CHANGELOG.md`, `MEMORY.md`, `docs/*` | `1a96574`..`c852e69` |
| 2026-10-25 | Complete Phases 31–36 (`v1.4.0`): Separate `routes.php` files, `FileConfig::ADMIN_DIR` child routing, `AdminNavigationRegistry` + `AdminSidebarRenderer` (3-state `expanded`/`icons`/`collapsed` icon sidebar, RBAC filtering, `pageName` active matching), `themes/admin-default` (`"parent": "default"`, 16 `components/admin/*.twig` + 5 `components/form/*.twig`), core admin controllers/services (`dashboard`, `extensions`, `themes`, `users`, `roles`, `audit-logs`), dynamic extension admin attachment (`menu`, `pagebuilder`, `confession`), and pluggable `themes/admin-ocean` | `app/*`, `resources/*`, `themes/{admin-default,admin-ocean}/*`, `extensions/{menu,pagebuilder,confession}/*`, `tests/*`, `docs/*`, `CHANGELOG.md`, `MEMORY.md` | `39b6679`..`f8666ff` |
| 2026-10-25 | Complete Phases 37–40 (`v1.5.0`): Unified Custom UI Component Library (`docs/UI_COMPONENTS.md`, custom `.ui-select-shell` + `UiSelect.js`, `.ui-input-shell` + `UiInput.js`, `.ui-textarea-shell` + `UiTextarea.js`, `.ui-check-shell`, `.btn.ui-btn`, `ui-controls.css`), `HttpFactory::fromGlobals()` host/scheme resolution, `UiComponentLibraryFeatureTest`, and live Chromium E2E browser verification | `resources/views/components/form/*`, `themes/default/*`, `themes/admin-default/*`, `extensions/confession/*`, `app/Http/Message/HttpFactory.php`, `tests/*`, `docs/*`, `CHANGELOG.md`, `MEMORY.md` | `322481f` |
| 2026-10-25 | Complete Phases 41–44 (`v1.6.1`): Dedicated Submit Confession page, 15-field Appeal Petition form, `extensions/poll`, `extensions/announcement`, and full live browser UI/UX & functional QA audit remediation | `app/*`, `assets/*`, `resources/*`, `themes/default/*`, `extensions/{confession,pagebuilder,auth,poll,announcement}/*`, `CHANGELOG.md`, `MEMORY.md` | `8c4a6b2` |
| 2026-10-25 | Complete Phases 45–51 (`v1.7.0`): Core `ContentScreener` & `HttpClient::postJson`, Confession screening & action/report hooks, `extensions/wordfilter` (`vendor/wordfilter`), `extensions/aimoderation` (`vendor/aimoderation`, 6 AI providers), `extensions/report` (`vendor/report`), and `extensions/ship` (`vendor/ship`, 1,000 male + 1,000 female curated first names) | `app/*`, `extensions/{confession,wordfilter,aimoderation,report,ship}/*`, `tests/*`, `docs/*`, `CHANGELOG.md`, `MEMORY.md` | `86375ab` |
| 2026-10-25 | Complete 217-item Security Audit & Remediation (Faz 0–6) + Admin Root Redirect (`RouteName::ADMIN` `/tr/yonetim` -> `/tr/yonetim/panel`, `/en/admin` -> `/en/admin/dashboard`) + Themeable HTML Error Pages (`ViewName::{ERROR_PAGE,ERROR_STATE}`, `themes/default/views/{errors/error.twig,components/error-state.twig}` with `themeWidget` appearance switcher & CSP nonce) | `app/*`, `resources/*`, `themes/default/*`, `extensions/*`, `tests/*`, `MEMORY.md` | `3b64234` |
| 2026-10-26 | Enforce mandatory rule in `agent.md` (§14, §22, §27, §28) forbidding inline styles (`<style>`, `style=""`) and inline scripts (`<script>`, `on*=""`) across all files and requiring `data-*` (`dataset`) attributes | `agent.md`, `MEMORY.md` | `HEAD` |
