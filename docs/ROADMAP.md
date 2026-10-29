# Roadmap

Ordered build phases for the framework and modular extensions/themes. Agents work phase by phase and **do not start a phase before the previous one meets its Definition of Done**. Each completed item is checked here, recorded in `MEMORY.md`, and committed.

The core stays domain-agnostic. Domain products are built as separate extensions and themes on top of the core.

---

## Completed Foundation Phases (Phases 0–12 — `v1.0.0`)

- [x] **Phase 0 — Repository & Infrastructure Bootstrap:** Git, Docker (`nginx`, `php-fpm`, `mariadb`, `redis`, `phpmyadmin`), `composer.json`, PHPStan max, PHP-CS-Fixer PER 2.0, PHPUnit, `CodebaseArchitectureTest`, `FileConfig`.
- [x] **Phase 1 — Kernel:** PSR-11 `Container`, `ProviderRegistry`, `EnvironmentLoader`, `FileLoader`, `ErrorHandler`, PSR-3 `Logger`, base enums.
- [x] **Phase 2 — HTTP Foundation:** PSR-7/17 messages, `Router` with cache, PSR-15 `MiddlewarePipeline` with `#[MiddlewareMeta]`, `RequestDtoFactory`, Response DTOs, Mappers.
- [x] **Phase 3 — Database & ORM:** `ConnectionManager`, `QueryBuilder`, `SchemaBuilder`, `MigrationRunner`, `BaseEntity` active-record chain, relations & eager loading without N+1, soft deletes, optimistic locking, `SeederRunner`.
- [x] **Phase 4 — i18n & View:** `Translator`, `LocaleResolver`, localized/locked routes, `TwigRenderer` (`t`, `route`, `csrf`, `asset`, `hook`), `LocalizedDate`, `Formatter`.
- [x] **Phase 5 — Support Services:** `SupportRegistry`, `Sanitizer`, `Uploader`, `Seo`, `Slugger`, `HttpClient` (SSRF guard), `RedirectGuard`.
- [x] **Phase 6 — Security Core:** `RedisCache` & `FileCache`, `SessionManager`, `CsrfGuard`, `AuthService` (Argon2id), `RateLimiter`, `SecurityHeadersMiddleware` (nonce CSP), `AuditLogger`.
- [x] **Phase 7 — RBAC:** `roles`/`permissions` tables, `PermissionKey`, default-deny `Authorizer` with cache invalidation and IDOR checks.
- [x] **Phase 8 — Hook System:** `HookDispatcher` (actions, filters, priorities, failure isolation) and `HookName`.
- [x] **Phase 9 — Extension & Theme Engine:** `ManifestValidator`, lifecycle (`install`, `uninstall`, `attach`, `detach`), package SHA-256/HMAC check, `ThemeManager`.
- [x] **Phase 10 — Asset Loader:** `AssetLoader` (dependency sort, versioning, SRI `sha384`, defer/async, conditions) and `loader.js`.
- [x] **Phase 11 — CLI & Scaffolding:** `bin/console` commands (`migrate`, `db:seed`, `cache:clear`, `route:list`, `assets:publish`, `extension:*`, `make:*`).
- [x] **Phase 12 — Hardening & `v1.0.0` Release:** Full `docs/SECURITY.md` audit, hosting configs (`deploy/hosting/*`), `CHANGELOG.md`.

---

## Completed Pagebuilder & Menu Phases (Phases 13–19 — `v1.1.0`)

- [x] **Phase 13 — Runtime Bootstrap Foundation:** `ExtensionRegistrar`, `ExtensionRuntime::bootAttached()` with failure isolation (`FAILED`), `ExtensionDependencyGuard`, theme chain activation at boot.
- [x] **Phase 14 — Theme Component Contract:** `PropType`, `PropDefinition`, `ComponentDefinition`, `ComponentManifestValidator`, `ThemeManager::activeComponents()`, `ThemeComponentRegistry`, `PropOptionsSourceInterface`.
- [x] **Phase 15 — Menu Extension (`extensions/menu`):** Entities, repositories, `MenuTreeService`, `MenuTargetValidator`, `MenuOptionsSource`, `MenuRenderer`, `components/menu.twig`, 9 admin routes (`menu.view`, `menu.manage`).
- [x] **Phase 16 — Pagebuilder Backend (`extensions/pagebuilder`):** `pb_layouts`, `pb_layout_versions`, `PagebuilderPrimitives`, `NodeTreeValidator`, `NodeTreeMover`, `LayoutService`, `LayoutRenderer`, `LayoutSlotListener`.
- [x] **Phase 17 — Pagebuilder Form Builder:** 12 admin routes (`pagebuilder.view`/`edit`/`publish`), dynamic prop forms, locale tabs, draft preview, publish & rollback.
- [x] **Phase 18 — Drag and Drop (SortableJS):** Vendored SortableJS `1.15.6` with SRI, `LayoutDnd.js` (`data-*`, pointer/touch/keyboard moves, `aria-live`).
- [x] **Phase 19 — Menu & Pagebuilder Hardening (`v1.1.0`):** Full security pass, query budget verification, `CHANGELOG.md`.

---

## Phase 20 — Core Fluent Schema, Theme Asset Pipeline & Component Data Hook

- [x] Fluent chainable `SchemaBuilder::create($table)->id()->foreignId()->boolean()->index()->foreign()->build()` without raw SQL
- [x] `ThemeManager` auto-registers active theme chain `assets.css` and `assets.js` into `AssetLoaderInterface`; `TwigRenderer` exposes `asset_styles()` and `asset_scripts()`
- [x] `HookName::COMPONENT_DATA` filter hook in `LayoutRenderer` and `slotContext` forwarding in `LayoutSlotListener`
- [x] Split `MEMORY.md` into `docs/memory/*.md` to obey the 300-line ceiling

**Done when:** fluent `->create()->...->build()` migrations, theme asset rendering with SRI/nonce, and `COMPONENT_DATA` hook pass unit/integration/feature tests.

---

## Phase 21 — Confession Domain Extension Schema, Entities, Repositories & Seeders (`extensions/confession`)

- [x] `extensions/confession/extension.json` (`vendor/confession`, depends on `vendor/menu` and `vendor/pagebuilder`) and PSR-4 registration
- [x] Extension-owned backed enums (`ConfessionTable`, `ConfessionColumn`, `ConfessionStatus`, `CommentStatus`, `AppealReason`, `ApplicantType`, `AppealStatus`, `FaqGroup`, `StoryMood`, `PopularPeriod`, `ReactionTargetType`, `ReactionType`, `ConfessionRoute`, `ConfessionPermission`, `ConfessionLang`)
- [x] Fluent migration `2026_10_24_000001_create_confession_tables.php` creating all 16 tables (`cf_settings`, `cf_setting_translations`, `cf_categories`, `cf_category_translations`, `cf_author_roles`, `cf_author_role_translations`, `cf_tags`, `cf_confessions`, `cf_confession_tags`, `cf_comments`, `cf_reactions`, `cf_appeals`, `cf_faqs`, `cf_faq_translations`, `cf_kvkk_matrix_rows`, `cf_kvkk_matrix_translations`)
- [x] Entities (`#[Table]`, `#[Fillable]`), Repositories (with eager loading), and `ConfessionDatabaseSeeder` (`tr` and `en`)

**Done when:** all 16 tables migrate up/down via fluent `SchemaBuilder`, seeders populate `tr`/`en` records, and repository eager-loading tests pass.

---

## Phase 22 — Confession Services, DTOs, Option Sources & Component Data Listener

- [x] Validated Request/Response DTOs (`CreateConfessionRequest`, `CreateCommentRequest`, `ToggleReactionRequest`, `CreateAppealRequest`, `ConfessionActionResponse`)
- [x] Domain services (`ConfessionService`, `StoryService`, `CommentService`, `ReactionService`, `AppealService`, `FaqService`, `SettingService`)
- [x] `CategoryOptionsSource` (`confession.categories`) and `FaqGroupOptionsSource` (`confession.faq_groups`)
- [x] `ConfessionComponentDataListener` on `HookName::COMPONENT_DATA` hydrating component `data`

**Done when:** services, DTO validation, option sources, and `ConfessionComponentDataListener` pass unit and integration tests.

---

## Phase 23 — Default Theme Modular CSS, Self-Hosted Icons & ES Modules (`themes/default`)

- [x] 11 modular CSS files (`<= 250` lines each, zero comments, zero external CDNs) in `themes/default/assets/dist/css/`
- [x] 6 ES module JS files (`ThemeToggle`, `StoryCarousel`, `WidgetTabs`, `ConfessionActions`, `DialogModal`, `FaqAccordion`) in `themes/default/assets/dist/modules/` (`export function init(element)`, zero `innerHTML`, zero comments)
- [x] `bin/console assets:publish` copies theme/extension assets to `public/assets/dist/` with SRI hashes

**Done when:** all CSS and JS files pass `CodebaseArchitectureTest` and `AssetLoader` renders them with SRI and CSP nonces.

---

## Phase 24 — Default Theme Layout Shell, 18 Pagebuilder Components & `en`/`tr` Localization

- [x] `themes/default/views/layout.twig` and partials (`header.twig`, `footer.twig`, `confession-card.twig`, `comment-item.twig`)
- [x] 18 modular component Twig templates (`views/components/*.twig`) registered in `themes/default/theme.json`
- [x] Complete `en` and `tr` translation parity in `themes/default/resources/lang/{en,tr}/theme.php` and `extensions/confession/resources/lang/{en,tr}/ext.php`

**Done when:** all 22 theme components validate in `ComponentManifestValidator` and pass `en`/`tr` translation parity tests.

---

## Phase 25 — Page Controllers, Localized Routes, Seeded Pagebuilder Layouts & Menus

- [x] `ConfessionPageController` (`home`, `detail`, `appeal`, `kvkk`) and `ConfessionActionController` (confession, comment, reaction, appeal POST endpoints)
- [x] Seeded localized menus (`header-main`, `footer-sections`, `footer-legal`, `footer-contact`) and published Pagebuilder slot trees (`home.*`, `detail.*`, `appeal.*`, `kvkk.*`)
- [x] Feature tests for all 4 pages in `en` and `tr` and all POST actions

**Done when:** all 4 pages render dynamically through Pagebuilder slots in `en` and `tr` and all form/JSON actions pass feature tests.

---

## Phase 26 — Final Security, Query Budget & Architecture Audit

- [x] Full `composer test`, `composer analyse`, `composer style`, query budget verification, and `CHANGELOG.md` / `MEMORY.md` sync

**Done when:** all quality gates are 100% green and `MEMORY.md` matches the repository state.

---

## Phase 27 — Strict Core & Default Theme Isolation + 100% ORM & Repository Enforcement (`v1.2.1`)

- [x] Move all confession domain CSS/JS and components into `extensions/confession` and enforce zero extension references in `app/`, `database/`, `resources/`, `themes/default/`, and `composer.json`
- [x] Enforce 1:1 `TableEnum` -> `BaseEntity` -> `BaseRepository` discipline across all 31 tables and `IsolationAndOrmArchitectureTest`

---

## Phase 28 — Confession Data Consistency, Dynamic Feed Filtering & Appeal Lookup (`extensions/confession`)

- [x] Collision-safe `serial_code`/`slug` generation across soft-deleted confessions (`ConfessionRepository::nextSerialNumber()`), view counter increment on detail page, and `CacheKey::VIEW` invalidation on mutations
- [x] Dynamic feed query filtering (`?category=`, `?tag=`, `?page=`) and appeal status lookup (`TRK-YYYY-XXXXXX` via GET query and `POST /appeal-removal/status`)

---

## Phase 29 — Confession Moderation & Admin Panel (`extensions/confession`)

- [x] `ConfessionAdminService`, `ConfessionAdminController`, `pages/admin.twig`, and 5 localized routes gated by `ConfessionPermission` (`confession.view`, `confession.moderate`, `confession.settings`)
- [x] Support `moderation.require_approval` setting for confession/comment moderation queues and `SecurityEvent::EXTENSION_ACTION` audit logging

---

## Phase 30 — Ready-to-Attach Auth Portal Plugin (`extensions/auth` — `vendor/auth`, `v1.3.0`)

- [x] Self-contained `extensions/auth` (`vendor/auth`) plugin kept `available` (inactive by default) with `AuthExtensionProvider`, `AuthPortalService`, `AuthPortalController`, localized `en`/`tr` views (`login`, `register`, `forgot-password`, `auth-card`), and `AuthExtensionFeatureTest`

---

## Modular Admin Panel, Class-Rendered Sidebar & Pluggable Admin Themes (`v1.4.0` — `docs/ADMIN_PANEL.md`)

- [x] **Phase 31 — Routing Separation, `ADMIN_DIR` Hierarchy, Navigation Registry & Sidebar Renderer:**
  - [x] Separate route translations into dedicated `routes.php` files in core and all extensions (`menu`, `pagebuilder`, `confession`, `auth`); forbid route keys in `ext.php`
  - [x] Add `FileConfig::ADMIN_DIR`, `ConfigKey::{ADMIN_DIR, VIEW_ADMIN_THEME}`, `LangKey::ROUTE_ADMIN`, `RouteDefinition::{isAdmin, pageName}`, and `Router::adminRoutes()` mounting all admin routes as children of `ADMIN_DIR`
  - [x] Add `AdminSidebarState` (`expanded`, `icons`, `collapsed`), `AdminNavGroup`, `AdminPageName`, `AdminNavItem`, `AdminNavigationRegistryInterface`/`AdminNavigationRegistry`, and `AdminSidebarRendererInterface`/`AdminSidebarRenderer` (RBAC-filtered, `pageName` active matching)
- [x] **Phase 32 — Default Admin Theme (`themes/admin-default`), Unified Tokens, 3-State Sidebar JS & Components:**
  - [x] `themes/admin-default/theme.json` (`"parent": "default"`, inheriting `tokens.css`, `base.css`, `icons.css`, `ThemeToggle.js` for 100% visual & color parity)
  - [x] Modular admin CSS (`admin-shell.css`, `admin-sidebar.css`, `admin-components.css`) and `AdminSidebar.js` ES module (3-state `expanded`/`icons`/`collapsed` toggle + `localStorage` persistence)
  - [x] 16 reusable `components/admin/*.twig` components and 5 centralized `components/form/*.twig` form components
- [x] **Phase 33 — Core Admin Panel Controllers, Services, DTOs & Views:**
  - [x] `AdminDashboardController` (`admin.dashboard`), `AdminExtensionController` (`admin.extensions`), `AdminThemeController` (`admin.themes`), and `AdminAccessController` (`admin.users`, `admin.roles`, `admin.audit_logs`)
- [x] **Phase 34 — Dynamic Extension Admin Attachment & View Component Refactoring:**
  - [x] Register `AdminNavItem` entries in `MenuProvider`, `PagebuilderProvider`, and `ConfessionProvider` on `attach` and clean up on `detach`
  - [x] Refactor extension admin views to extend the unified admin layout shell, pass defined `pageName`s, and use `components/admin/*` and `components/form/*`
- [x] **Phase 35 — Pluggable Multi-Theme Admin Verification:**
  - [x] Secondary admin theme fixture (`themes/admin-ocean`) and `ThemeManager` admin theme resolution (`ConfigKey::VIEW_ADMIN_THEME`) proving unlimited admin theme switching
- [x] **Phase 36 — Security, Accessibility, Query Budget & Architecture Hardening (`v1.4.0`):**
  - [x] Full 403/CSRF/IDOR matrix, architecture enforcement for `AdminSidebarRenderer`, `pageName` active check, centralized form components, PHPStan max, and release sync

---

## Unified Custom UI Component Library & Live Browser E2E Verification (`v1.5.0` — `docs/UI_COMPONENTS.md`)

- [x] **Phase 37 — Custom UI Component Templates (`resources/views/components/form/*`):**
  - [x] Upgrade `select.twig` (`ui_select`) to custom interactive `.ui-select-shell` (`data-module="UiSelect"`) with hidden `.ui-select-native`, custom `.ui-select-trigger`, floating `.ui-select-popover`, search filter, and `.ui-select-option` items with `fa-solid fa-check`
  - [x] Upgrade `input.twig` (`ui_input`) to custom `.ui-input-shell` (`data-module="UiInput"`) with contextual Font Awesome leading icons, password show/hide toggle, search clear button, and number `-`/`+` stepper buttons
  - [x] Upgrade `textarea.twig` (`ui_textarea`), `checkbox.twig` (`ui_checkbox` with custom `.ui-check-box` + `fa-solid fa-check` and `.ui-switch-track`), and `button.twig` (`ui_button`)
- [x] **Phase 38 — Unified UI Controls CSS & ES Modules (`themes/default` + Child Themes):**
  - [x] Create `themes/default/assets/dist/css/ui-controls.css` and `themes/default/assets/dist/modules/{UiSelect,UiInput,UiTextarea}.js`, register in `themes/default/theme.json`, clean up legacy raw `input`/`select`/`textarea` CSS rules, and publish assets
- [x] **Phase 39 — Architecture & Feature Test Suite for Custom UI Component Library:**
  - [x] Enforce custom `.ui-*-shell` rendering in `CodebaseArchitectureTest` and add `UiComponentLibraryFeatureTest`
- [x] **Phase 40 — Live Headless Browser E2E Verification (`v1.5.0`):**
  - [x] Run live Chromium browser E2E verification across `themes/default`, `themes/admin-default`, `themes/admin-ocean`, and attached extensions (`UiSelect`, `UiInput`, `UiTextarea`, `AdminSidebar`, `ThemeToggle`), update `MEMORY.md` & `CHANGELOG.md`, and commit

---

## Completed Community Feature & QA Phases (Phases 41–44 — `v1.6.1`)

- [x] **Phase 41–44:** Dedicated Submit Confession page, 15-field Appeal Petition form, `extensions/poll`, `extensions/announcement`, and full live browser UI/UX & functional QA audit remediation

---

## Community & Moderation Extensions (`v1.7.0` — `docs/COMMUNITY_EXTENSIONS.md`)

- [x] **Phase 45 — Core Content Screening Pipeline & SSRF-Guarded JSON POST (`app/`):**
  - [x] Add `ScreeningDecision`, `ContentScreeningSubject`, `ContentScreeningResult`, `HookName::CONTENT_SCREEN`, `ContentScreenerInterface`/`ContentScreener`, and `HttpClientInterface::postJson()`
- [x] **Phase 46 — Confession Screening Integration & Action Hook Points (`extensions/confession`):**
  - [x] Screen confession and comment submissions via `ContentScreenerInterface` (`REJECTED` -> `422`, `FLAGGED` -> `PENDING`), add `confession.card.actions`, `confession.detail.actions`, and `comment.item.actions` hooks, and add `ConfessionReportTargetListener`
- [x] **Phase 47 — Banned Word Filter Extension (`extensions/wordfilter` — `vendor/wordfilter`):**
  - [x] 3 `wf_*` tables + entities + repositories, Turkish/leet/separator `TermNormalizer`, `HookName::CONTENT_SCREEN` priority `10` listener, and localized admin panel (`/tr/yonetim/yasakli-kelimeler*`, `/en/admin/word-filter*`)
- [x] **Phase 48 — Multi-Provider AI Moderation Extension (`extensions/aimoderation` — `vendor/aimoderation`):**
  - [x] 3 `am_*` tables + entities + repositories, 6 AI providers (`DeepSeek`, `OpenAI`, `xAI Grok`, `Mistral`, `Anthropic Claude`, `Google Gemini`), env-only API keys, verdict caching, daily cap & failure policy, and localized admin panel (`/tr/yonetim/yapay-zeka-moderasyonu*`, `/en/admin/ai-moderation*`)
- [x] **Phase 49 — Content Reporting Extension (`extensions/report` — `vendor/report`):**
  - [x] 5 `rp_*` tables + entities + repositories, decoupled `report.target.resolve`/`report.target.moderate` hooks, report modal & `ReportDialog.js`, auto-hide threshold, and localized admin panel (`/tr/yonetim/raporlar*`, `/en/admin/reports*`)
- [x] **Phase 50 — Curated Name Ship Extension (`extensions/ship` — `vendor/ship`):**
  - [x] 4 `sh_*` tables + entities + repositories, 1,000 popular male + 1,000 popular female first-name seeder (surname/free-text forbidden), `/tr/shipler` & `/en/ships` page, Pagebuilder components (`ship-board`, `sidebar-ship-card`), `ShipActions.js`, and localized admin panel (`/tr/yonetim/shipler*`, `/en/admin/ships*`)
- [x] **Phase 51 — `v1.7.0` Security, Query Budget & Architecture Hardening:**
  - [x] Full 403/CSRF/IDOR matrix, query budget & architecture verification across all 4 extensions, and `MEMORY.md` / `CHANGELOG.md` sync

---

## Multisite Subdomain Franchise Network (`v1.8.0` — `docs/MULTISITE.md`)

- [x] **Phase 52 — Domain-Free Core Site Context & Two-Stage Extension Boot (`app/`):**
  - [x] Add `SiteContextInterface`/`SiteContext` (table prefixing in `ConnectionManager`/`SchemaBuilder`, cache namespace scoping, upload subdir), `ConfigKey::TRUSTED_HOSTS`, `HookName::SITE_RESOLVE`, and `"scope": "platform"|"site"` two-stage boot in `ExtensionRuntime`
- [x] **Phase 53 — Franchise Extension Schema, Host Resolution & Master Admin (`extensions/franchise` — `vendor/franchise`):**
  - [x] 4 unprefixed `fr_*` master tables + entities + repositories, `SiteResolveListener` on `HookName::SITE_RESOLVE`, subdomain validation & reservation guard, and master admin panel (`/tr/yonetim/bayilik*`, `/en/admin/franchises*`)
- [x] **Phase 54 — Setup Mode Prompt, Subdomain Applications & Idempotent Provisioning:**
  - [x] General Confession Hub vs Directory-Only setup prompt (`general_hub` / `directory_only`), public community directory & application flow (`/tr/topluluklar`, `/en/communities`), and `FranchiseProvisioner` (prefixed migrations, seeding, owner provisioning)
- [x] **Phase 55 — Master Override (Suspend/Close/Edit & Single-Use SSO) & Deployment Configs:**
  - [x] Master suspend (`503`), close (`410`), edit, and 60-second host-bound SSO operator login (`fr_tokens`), plus wildcard host documentation in `docs/DOCKER.md` and `docs/HOSTING.md`
- [x] **Phase 56 — `v1.8.0` Cross-Site Isolation, Security & Final Verification:**
  - [x] Cross-site DB/cache/session/RBAC isolation tests, full test/PHPStan/style gate verification, and `MEMORY.md` / `CHANGELOG.md` release sync

---

## Completed Hardening, Theme & UX Phases (Phases 57–72 — `v1.9.0`..`v1.11.0`)

- [x] **Phases 57–64 (`v1.9.0`):** Standalone Admin Login & Error pages (`401`/`403`/`404`/`429`/`500`), recursive PSR-7 `$_FILES`, single-pass route matching, multisite Redis/FileCache isolation, `AssetLoader` digest memoization, nested DB transactions & atomic counters, AI moderation timeouts (`<= 5s`).
- [x] **Phases 65–71 (`v1.10.0`):** Seeded `admin` account, self-hosted `Outfit` font, session flash messaging, `ui_*` label/error enhancements, admin topbar locale switcher, Font Awesome glyph expansion, DB index optimization, atomic SSO token consumption.
- [x] **Phase 72 (`v1.11.0`):** 4-tab Appearance Widget (`surface`, `accent`, `font`, `layout`), self-hosted `Caveat` handwriting font, `header`/`sidebar` navigation modes, `single`/`double`/`triple` column layouts, SSR cookie persistence, storage cache persistence (`storage/cache/*.json`), and CSRF slot tree caching.

---

## Platform Services, Architecture Alignment & New Extensions (`v1.12.0` → `v2.0.0`)

- [x] **Phase 73 — Fallback Layout Alignment & Documentation Synchronization:**
  - [x] Align `resources/views/layout.twig` with CSRF meta, `asset_styles`/`asset_scripts` CSP nonces, dynamic locale, flash alert banner, and toast shell; sync `docs/ROADMAP.md`, `docs/PLATFORM_SERVICES.md`, `docs/PLATFORM_EXTENSIONS.md`, and `MEMORY.md` commit hashes.
- [x] **Phase 74 — Constructor Collaborator Injection & Backed Icon Enum Alignment (`agent.md` §7, §12):**
  - [x] Eliminate inline collaborator fallback instantiation in `ErrorHandlingMiddleware` and replace hardcoded `'fa-*'` icon strings in PHP with backed icon enums (`AdminIcon` and extension `*Icon` enums) enforced by architecture tests.
- [x] **Phase 75 — Core Asynchronous Queue & Task Scheduler (`app/Queue`, `app/Scheduling`):**
  - [x] Add `QueueInterface`, `JobHandlerInterface`, `JobRegistryInterface`, `DatabaseQueue`, `RedisQueue`, `SyncQueue`, `QueueWorker`, `SchedulerInterface`, `CronExpression`, `queue_jobs`/`failed_jobs` migrations, and CLI `queue:*` / `schedule:run` commands.
- [x] **Phase 76 — Asynchronous AI Moderation Mode (`extensions/aimoderation`):**
  - [x] Add `sync`/`async` execution mode (`AimoderationScreenJob`) and `HookName::CONTENT_SCREEN_RESOLVED` callback dispatch for non-blocking content moderation.
- [x] **Phase 77 — Pre-Deployment Optimizer & Cache Warmup (`bin/console optimize` / `cache:warmup`):**
  - [x] Add `CacheWarmerInterface`, `CacheOptimizer`, and CLI commands (`optimize`, `cache:warmup`, `optimize:clear`) to pre-compile realpath, SRI digest, i18n, component manifest, Twig template, and route caches.
- [x] **Phase 78 — Dynamic Admin Dashboard Widget Hook (`HookName::ADMIN_DASHBOARD_WIDGETS`):**
  - [x] Add `DashboardWidget` DTO, RBAC-filtered widget aggregation in `AdminDashboardService`, `dashboard-widget-grid.twig`, and extension KPI widget listeners.
- [x] **Phase 79 — Media Library Extension (`extensions/media` — `vendor/media`):**
  - [x] 4 `md_*` tables, EXIF-stripping image sanitizer & variant generator, `MediaOptionsSource` (`media.items`), and localized admin media manager.
- [x] **Phase 80 — Notification Center Extension (`extensions/notification` — `vendor/notification`):**
  - [x] `HookName::NOTIFICATION_DISPATCH`, 3 `nt_*` tables, header notification bell widget (`NotificationBell.js`), ETag unread feed endpoint, user preferences, and admin broadcast panel.
- [x] **Phase 81 — Two-Factor Authentication Extension (`extensions/two-factor` — `vendor/two-factor`):**
  - [x] `HookName::AUTH_CHALLENGE`, 3 `tf_*` tables, RFC 6238 TOTP (`sodium_crypto_secretbox` encrypted secrets + replay guard), Argon2id recovery codes, challenge UI, and admin policy panel.
- [x] **Phase 82 — Backup & Recovery Extension (`extensions/backup` — `vendor/backup`):**
  - [x] 2 `bk_*` tables, chunked ORM NDJSON + manifest encrypted `ZipArchive` exporter, scheduled retention pruning task, CLI restore command, and admin backup manager.
- [x] **Phase 83 — Full Security, Architecture, Query Budget & `v2.0.0` Release Hardening:**
  - [x] Full `docs/SECURITY.md` audit, 403/CSRF/IDOR matrix across all new extensions, E2E verification, and `MEMORY.md` / `README.md` / `CHANGELOG.md` sync.

---

## Performance, PageSpeed & SEO Optimization Phases (`v2.1.0` — Phases 84–95)

- [x] **Phase 84 — Core `SeoInterface` & `App\Support\Seo` Enhancement and Theme `<head>` Integration:**
  - [x] Add `setRobots`, `setOpenGraph`, `setTwitterCard`, `setPaginationLinks`, `addSchemaGraph`, JSON-LD schema builder with CSP nonce, `seo_meta()` Twig function, `SEO_META_BUILD`/`SEO_SITEMAP_ENTRIES` hook enums, and layout integration across `themes/default` and `resources/views`.
- [x] **Phase 85 — `AssetLoader` Minification, Bundle Pipeline, Preloads & Conditional Assets:**
  - [x] Add `AssetBundler` (CSS/JS minification + `.gz` pre-compression), `registerPreload()`/`renderPreloads()`, `asset_preloads()` Twig function, and condition-aware manifest asset loading in `ExtensionRegistrar`.
- [x] **Phase 86 — Font Awesome Subsetting, Swap Mode & Core Web Vitals (CLS/INP):**
  - [x] Configure `font-display: swap` in `icons.css`, add font preloads (`fa-solid-900.woff2`, `outfit-latin.woff2`) to `theme.json` assets and `ThemeManager`, and add non-blocking `requestIdleCallback` scheduling in `loader.js`.
- [x] **Phase 87 — Web Server, Nginx Tuning, PHP-FPM OPcache JIT/Preload & Lazy Session ETag:**
  - [x] Automatic `xxh128` body ETag and 304 Not Modified generation in `SecurityHeadersMiddleware`, Nginx `gzip_static` + `open_file_cache`, `php.prod.ini` OPcache JIT 1255, and `.htaccess` AVIF/365d cache headers.
- [x] **Phase 88 — SEO Extension (`extensions/seo` — `vendor/seo`):**
  - [x] `se_settings`, `se_meta_rules`, `se_redirects` tables, dynamic XML sitemaps (`/sitemap.xml`), `/robots.txt`, route-level meta rules, 301/302 redirects on `site.resolve`, and admin SEO manager.
- [x] **Phase 89 — Performance Extension (`extensions/performance` — `vendor/performance`):**
  - [x] Full-page guest response microcache with CSRF/CSP nonce placeholder substitution, Chromium Speculation Rules prerendering, `WebVitalsCollector.js` client telemetry beacon, and admin CWV telemetry panel.
- [x] **Phase 90 — Feed & Social Extension (`extensions/feed` — `vendor/feed`):**
  - [x] Multilingual RSS 2.0 (`/feed.xml`) and JSON Feed 1.1 (`/feed.json`), automated 1200x630 vector SVG & WebP card generation, feed head links, and content change invalidation.
- [x] **Phase 91 — Media Extension Responsive Variants & Picture Component (`extensions/media`):**
  - [x] Responsive WebP multi-size variants (`thumb` 320w, `medium` 640w, `large` 960w, `xlarge` 1280w), `<picture>` component with `loading="lazy"` and `fetchpriority`, and `ui_picture` Twig helper.
- [x] **Phase 92 — Confession & Poll Extension Query, Cache & SEO Integration:**
  - [x] Eliminate `confession.card_poll` N+1 queries via batch feed preload (`confession.feed_loaded`), `ConfessionSeoService` Schema.org `DiscussionForumPosting`/`BreadcrumbList`/`FAQPage` generator, and sitemap/feed hooks.
- [x] **Phase 93 — Platform Extensions Optimization (Pagebuilder, Menu, Franchise):**
  - [x] Pagebuilder Sortable/LayoutDnd admin-only conditional asset isolation, menu tree in-memory/cache store caching with `clearTreeCache`, `SiteNavigationElement` schema, franchise directory SEO and sitemap hook.
- [x] **Phase 94 — Pre-Deployment Optimizer Expansion (`bin/console optimize`):**
  - [x] `CacheOptimizer` `cache.warmup` and `cache.clear` hook integration, dynamic sitemap pre-generation, RSS/JSON feed warmup, and CLI optimization test suite verification.
- [x] **Phase 95 — Full Security, Architecture, Query Budget, Lighthouse & Release Verification (`v2.1.0`):**
  - [x] Full test suite (192 tests, 737,504 assertions), PHPStan max (0 errors), PHP-CS-Fixer clean formatting, zero comments enforced across codebase.
- [x] **Phase 96 — Page Load Speed Overhaul, Single CSS Bundle (`bundle-app.min.css`), Full-Page Guest Cache Activation & Network Optimization (`v2.1.1`):**
  - [x] Consolidate 22 separate CSS files down to 1 (`bundle-app.min.css` / `bundle-admin.min.css`) in `AssetsPublishCommand` and `AssetLoader`, eliminating HTTP/1.1 waterfall latency and 6-connection browser head-of-line blocking.
  - [x] Activate `vendor/performance` extension and `PageCacheMiddleware`, serving cached guest pages from Redis (`X-Page-Cache: HIT`) in ~1-2ms with dynamic CSRF and CSP nonce substitution.
  - [x] Fix `HookDispatcher::render()` to pass action output through registered template filter listeners, activating Chromium Speculation Rules prerendering (`<script type="speculationrules">`) and Web Vitals telemetry beacon.
  - [x] Enable persistent MariaDB PDO connections (`PDO::ATTR_PERSISTENT => true`) in `ConnectionManager` to eliminate per-request TCP handshakes and TLS/auth negotiation.
  - [x] Tune Nginx network stack (`sendfile on`, `tcp_nopush on`, `tcp_nodelay on`, `keepalive_timeout 65s`, `keepalive_requests 1000`, `open_file_cache_min_uses 1`) in `default.conf` and `nginx.vps.conf`.
  - [x] Fix MariaDB feed migration reserved keyword collision by renaming `FeedColumn::KEY` to `FeedColumn::SETTING_KEY = 'setting_key'`.
  - [x] Clean up redundant legacy `<link rel="stylesheet">` tags from core and theme layout templates.
- [x] **Phase 97 — Complete Full-Stack Performance Suite: JS Bundling, HTML Minifier, PWA SW, HTTP/2 & OPcache Preload (`v2.1.2`):**
  - [x] Aggregate 18 JS modules into `bundle-app.min.js` and `bundle-admin.min.js` with IIFE module registry (`window.__modules`) and instant in-memory lookup.
  - [x] Add `HtmlMinifier` to strip redundant whitespace and compress cached HTML payloads by 30% in `PageCacheService`.
  - [x] Add PWA Service Worker (`public/sw.js`) with Cache-First strategy for static assets (`/assets/dist/*`) and automatic registration in `loader.js`.
  - [x] Enable HTTP/2 (`http2 on;`) in `docker/nginx/default.conf` and `deploy/hosting/nginx.vps.conf`.
  - [x] Add PHP-FPM OPcache Preload (`docker/php/preload.php`) pre-compiling core framework classes and router at boot.
- [x] **Phase 98 — CSP Nonce Integration, Font Asset URL Rebasing & Telemetry Route Fix (`v2.1.3`):**
  - [x] Introduce `CspNonceInterface` and `CspNonce` singleton in `App\Security`, wiring `$twig->setCspNonceProvider()` to guarantee request CSP nonce availability in all views and passing nonce to `<script type="speculationrules">`.
  - [x] Rebase font relative paths in `AssetBundler::minifyCss()` from `../webfonts/` to `webfonts/` to align with `/assets/dist/bundle-app.min.css` location, eliminating 404 font errors and preload mismatch warnings.
  - [x] Add fallback font publishing in `AssetsPublishCommand` to `public/assets/webfonts/`.
  - [x] Fix `vendor/performance` route translation keys (`ext.performance.routes.*`) and assign `PerformanceRoute::ACTIONS_BEACON` to `MiddlewareGroup::API` to allow CSRF-free browser telemetry beacons.




