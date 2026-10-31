# Changelog

All notable changes are recorded here. Format follows Keep a Changelog, versions follow Semantic Versioning.

Rules for agents:

- Add an entry under `Unreleased` for every user-visible or architectural change.
- Group entries as `Added`, `Changed`, `Deprecated`, `Removed`, `Fixed`, `Security`.
- Security fixes are never described in a way that helps exploitation before a patch is released.
- Move `Unreleased` entries under a version heading at release time.

---

## [Unreleased]

### Added

- Phase 99: Added worker memory memoization for verified database tables in `SchemaBuilder::hasTable()`, reducing MariaDB `information_schema.TABLES` lookups from multiple per request to 0 on warm worker requests, while preserving full SQLite `:memory:` test isolation.
- Phase 99: Added static memory memoization for attached extension records in `ExtensionRepository::findAllAttached()` with cache invalidation on extension lifecycle mutations (`save()`, `deleteByName()`).
- Phase 99: Added in-memory settings map caching across `FranchiseSettingRepository`, `FeedSettingRepository`, `BackupSettingRepository`, and `PerformanceSettingRepository` to eliminate repeated `SELECT * FROM ...settings` queries during application boot.

### Changed

- Phase 103: Unified project and brand identity as `itirof` across `config/app.php` (`ConfigKey::APP_NAME`, `DB_NAME`, `DB_USER`), `ConnectionManager`, `docker-compose.yml`, `composer.json`, `.env.example`, `.github/workflows/ci.yml`, `themes/default` (`theme.shell.brand_name`), `extensions/confession` (`ext.php` EN/TR titles, `ConfessionTaxonomySeeder`, `SettingRepository`), `extensions/feed` (`OgImageGenerator`), `public/sw.js`, `README.md`, and `LICENSE`.
- Phase 102: Streamlined header navigation density in both English and Turkish: replaced text label in the appearance trigger with an accessible palette icon button (`btn-icon`, `aria-label`, `title`), added compact search trigger label (`theme.shell.search_quick`), and enforced `white-space: nowrap` and `flex-wrap: nowrap` on `.desktop-nav .menu-link` to eliminate vertical multi-line text wrapping across all viewports.
- Phase 99: Scaled PHP-FPM concurrency pool in `docker/php/php-fpm.conf` (`pm.max_children = 20`, `pm.start_servers = 4`, `pm.min_spare_servers = 2`, `pm.max_spare_servers = 6`, `pm.max_requests = 1000`) to eliminate request queueing under concurrent navigation.
- Phase 99: Switched default Speculation Rules eagerness in `SpeculationRulesService` from `moderate` (hover-triggered) to `conservative` (pointerdown-triggered), preventing worker saturation from 5-10 concurrent speculative prefetch requests.

### Fixed

- Phase 104: Seeded all attached domain and platform extensions in the `itirof` MariaDB database, automatically cleared stale `CacheStoreInterface` entries on `db:seed` in `SeedCommand` and `optimize` in `CacheOptimizer`, removed the continuous `penWrite` wobble animation on `.anim-fa-brand` in `themes/default/assets/dist/css/base.css`, fixed responsive header navigation/action-bar collision at medium/tablet widths (`1024px`/`1180px` breakpoints in `layout.css` and `utilities-responsive.css`), scoped single-column `--container-max` to `.main-content` in `theme-variants.css`, aligned `.pb-col-*` and `.story-stage-wrap` breakpoints (`stories-stage.css`), upgraded Story Stage fullscreen mode to an Instagram Stories 9:16 cinema viewer on desktop and `100vw` x `100dvh` edge-to-edge viewer on mobile with animated progress bars and swipe gestures (`story-stage.twig`, `stories-stage.css`, `StoryCarousel.js`), fixed `.an-banner__cta` button classes (`btn-primary btn-sm`) in `announcement-banner.twig`, computed fresh SHA-384 SRI digests directly from file content in `CacheOptimizer::warmupAssets()`, added `filemtime`-based cache reload in `AssetLoader::loadDiskCache()` across PHP-FPM workers, and unlinked stale `asset_digests.json` in `AssetsPublishCommand`.
- Phase 101: Resolved empty homepage rendering fallback scaffold ("About the Platform") by provisioning missing MariaDB core tables (`roles`, `permissions`, `extensions`, `user_roles`, `role_permissions`, `audit_logs`), running core seeders for administrator roles and permissions, and installing and attaching all 18 domain and platform extensions (`menu`, `pagebuilder`, `confession`, `poll`, `announcement`, `ship`, `auth`, `wordfilter`, `aimoderation`, `report`, `franchise`, `media`, `notification`, `two-factor`, `backup`, `seo`, `performance`, `feed`), restoring the community stories stage, confession feed, interactive polls, and navigation.
- Phase 100: Fixed Subresource Integrity (SRI) digest mismatch on `bundle-app.min.css` and `bundle-app.min.js` caused by stale Service Worker cache (`public/sw.js` bumped to `v2.1.4`, switched CSS/JS bundles to Network-First with Cache fallback, purged obsolete caches on install and activate, and registered proactive `reg.update()` in `loader.js`).
- Phase 100: Added `'ver'` content hash in `CacheOptimizer::warmupAssets()` for `asset_digests.json` so CSS and JS bundles get URL-versioned query parameters (`bundle-app.min.css?v=...`, `bundle-app.min.js?v=...`).
- Phase 100: Fixed Chrome "font preloaded but not used" warning on `fa-solid-900.woff2` and `outfit-latin.woff2` by rendering font preloads with clean URLs matching CSS `@font-face` definitions without query strings.
- Phase 99: Fixed Service Worker asset cache misses for versioned URLs (`?v=...`) by specifying `{ ignoreSearch: true }` in `public/sw.js` `caches.match()`.
- Phase 99: Fixed `TwigRenderer` theme context cache isolation to resolve dynamic cookie and settings overrides on each SSR render.
- Phase 98: Fixed Chromium CSP violation blocking inline Speculation Rules (`<script type="speculationrules">`) by introducing `CspNonceInterface` and `CspNonce` singleton in `App\Security`, wiring `$twig->setCspNonceProvider()`, and automatically passing request's CSP nonce to `hook('head.end')` and `hook('body.end')`.
- Phase 98: Fixed 404 font load errors (`fa-solid-900.woff2`, `outfit-latin.woff2`, `fa-regular-400.woff2`, etc.) and font link preload warnings by rebasing relative webfont paths in `AssetBundler::minifyCss()` from `../webfonts/` to `webfonts/`, aligning with `/assets/dist/bundle-app.min.css` location, and added fallback font directory copy in `AssetsPublishCommand`.
- Phase 98: Fixed 403 Forbidden CSRF error on `actions/web-vitals` browser telemetry beacon by assigning `PerformanceRoute::ACTIONS_BEACON` to `MiddlewareGroup::API` (bypassing CSRF check for asynchronous beacons) and qualifying route translation keys with `ext.performance.routes.` in `extensions/performance/resources/lang/{en,tr}/routes.php`.

### Performance

- Phase 104: Reduced cold-start / initial page load latency from ~2,883 ms down to ~82 ms (`X-Page-Cache: HIT` on the very first request) by moving default settings seeding to lazy repository lookups in `FeedSettingRepository`, `PerformanceSettingRepository`, and `FranchiseSettingRepository`, removing eager `hasTable()` / seeder queries and listener instantiations from `FeedProvider::boot()`, `PerformanceProvider::boot()`, and `FranchiseProvider::boot()`, pre-warming `/en/confessions` and `/tr/itiraflar` into `PageCacheService` during `bin/console optimize`, merging `FileLoader` and `Translator` disk caches on shutdown without clobbering `CacheOptimizer` artifacts, and enabling OPcache preloading (`docker/php/preload.php`) and JIT (`1255`) in `docker/php/php.dev.ini`.
- Phase 99: Reduced warm request latency from 2,282 ms down to 33 ms (~75x speedup), completely eliminating database queries during application boot and request handling.

---

## [2.1.2] - 2026-10-29

### Added

- Phase 97: Added `bundleModuleRegistry` to `AssetBundler` and `AssetsPublishCommand` aggregating 18 frontend JS modules into `bundle-app.min.js` and `bundle-admin.min.js` with an in-memory `window.__modules` registry.
- Phase 97: Added `HtmlMinifier` in `app/Support/HtmlMinifier.php` stripping redundant inter-tag whitespace and collapsing multiple spaces while preserving `<pre>`, `<textarea>`, and `<script>` blocks intact, achieving ~30% payload reduction on cached HTML responses in `PageCacheService`.
- Phase 97: Added PWA Service Worker (`public/sw.js`) with Cache-First strategy for static assets (`/assets/dist/*`) and automatic registration in `loader.js`.
- Phase 97: Enabled HTTP/2 protocol (`http2 on;`) in `docker/nginx/default.conf` and `deploy/hosting/nginx.vps.conf`.
- Phase 97: Added OPcache preloading script (`docker/php/preload.php`) pre-compiling core framework classes, PSR-7 messages, router, and query builder at PHP-FPM boot.

### Changed

- Phase 97: Updated `AssetLoader::renderScripts()` to serve single bundled `<script type="module" src="...bundle-app.min.js">` tag with SRI and defer attributes, dropping frontend JS requests from 18 to 2.
- Phase 97: Updated `loader.js` to look up modules in `window.__modules` before attempting dynamic network imports, and use `import.meta.url` for bulletproof module path resolution.

---

## [2.1.1] - 2026-10-29

### Changed

- Phase 96: Consolidated 22 separate stylesheet requests down to 1 single aggregated bundle (`bundle-app.min.css` / `bundle-admin.min.css`) via `AssetsPublishCommand` and `AssetLoader`, eliminating HTTP/1.1 waterfall latency and 6-connection browser head-of-line blocking.
- Phase 96: Activated `vendor/performance` extension and full-page microcaching in `PageCacheMiddleware`, serving cached guest pages directly from Redis in ~1-2ms with dynamic CSRF token and CSP nonce placeholder substitution.
- Phase 96: Prepend active locale to page cache keys in `PageCacheService::resolveCacheKey` to prevent cross-language cache collisions between English and Turkish users.
- Phase 96: Enhanced `HookDispatcher::render()` to filter action output through registered template filter listeners, activating Chromium Speculation Rules prerendering (`<script type="speculationrules">`) and Web Vitals telemetry collector scripts.
- Phase 96: Configured persistent MariaDB PDO connections (`PDO::ATTR_PERSISTENT => true`) in `ConnectionManager` for non-testing environments, eliminating per-request TCP connection overhead.
- Phase 96: Tuned Nginx network stack with `sendfile on`, `tcp_nopush on`, `tcp_nodelay on`, `keepalive_timeout 65s`, and `keepalive_requests 1000` in `docker/nginx/default.conf` and `deploy/hosting/nginx.vps.conf`.
- Phase 96: Renamed `FeedColumn::KEY` to `FeedColumn::SETTING_KEY = 'setting_key'` to prevent MariaDB reserved keyword collision during feed extension schema migrations.
- Phase 96: Removed redundant legacy `<link rel="stylesheet">` tags from core and theme layout / error templates.

---

## [2.1.0] - 2026-10-29

### Added

- Phase 84: Core `SeoInterface` & `App\Support\Seo` Enhancement and Theme `<head>` Integration (`setRobots`, `setOpenGraph`, `setTwitterCard`, `setPaginationLinks`, `addSchemaGraph`, JSON-LD schema builder with CSP nonce, `seo_meta()` Twig function, `SEO_META_BUILD`/`SEO_SITEMAP_ENTRIES` hook enums, layout integration across `themes/default` and `resources/views`).
- Phase 85: `AssetLoader` Minification, Bundle Pipeline, Preloads & Conditional Assets (`AssetBundler` CSS/JS minifier + `gzencode(..., 9)` pre-compression in `AssetsPublishCommand`, `registerPreload()` / `renderPreloads()`, `asset_preloads()` in Twig, condition-aware asset registration in `ExtensionRegistrar`).
- Phase 86: Font Awesome Swap Mode & Core Web Vitals CLS/INP (`font-display: swap` in `icons.css`, critical WOFF2 font preloads in `ThemeManager` & `themes/default/theme.json`, and non-blocking `requestIdleCallback` module initialization in `loader.js`).
- Phase 87: Web Server, Nginx Tuning, OPcache JIT & ETag / 304 Support (`HttpStatus::NOT_MODIFIED = 304`, `LangKey::HTTP_NOT_MODIFIED` enums & translations, automatic `xxh128` body ETag and 304 Not Modified generation in `SecurityHeadersMiddleware`, `gzip_static on` and `open_file_cache` in `default.conf` & `nginx.vps.conf`, OPcache JIT 1255 & realpath cache in `php.prod.ini`, AVIF/365d cache headers in `.htaccess` and `htaccess.apache`, and `SecurityHeadersMiddlewareTest`).
- Phase 88: SEO Extension (`vendor/seo`), Dynamic Sitemaps, Robots, Meta Overrides & 301 Redirects (`extensions/seo/` package, `se_settings`, `se_meta_rules`, `se_redirects` tables, `SitemapService`, `RobotsService`, `SeoRedirectListener` on `site.resolve`, `SeoMetaBuildListener` on `seo.meta_build`, `SeoAdminController`, keyword rendering in `SeoInterface`, file-extension slug preservation in `Router`, and feature tests).
- Phase 89: Performance Extension (`vendor/performance`), Full-Page Cache, Speculation Rules & Core Web Vitals RUM Telemetry (`extensions/performance/` package, `pf_settings`, `pf_vitals_metrics` tables, `PageCacheService` with dynamic CSRF & CSP nonce placeholder substitution, `PageCacheMiddleware`, `SpeculationRulesService` Chromium prerender injection, `WebVitalsService` & `WebVitalsCollector.js` client beacon, `PerformanceAdminController`, `MiddlewareName::PAGE_CACHE`, and feature tests).
- Phase 90: Feed & Syndication Extension (`vendor/feed`), RSS 2.0, JSON Feed 1.1 & Dynamic SVG/WebP Social OG Image Card Generator (`extensions/feed/` package, `fd_settings` table, `FeedService` for `/feed.xml` and `/feed.json` with cache & `HookName::FEED_ITEMS`, `OgImageGenerator` 1200x630 vector cards, `FeedHeadLinkListener`, `FeedMetaBuildListener`, `FeedInvalidateListener`, `FeedAdminController`, and feature tests).
- Phase 91: Media Extension Responsive `<picture>` Elements & Multi-Size WebP Variants (`MediaImageProcessor::generateResponsiveVariants` generating `thumb` 320w, `medium` 640w, `large` 960w, `xlarge` 1280w, `MediaService::generateVariantsForItem`, `components/media/picture.twig` responsive picture component, `ViewName::MEDIA_PICTURE`, `ui_picture` Twig helper, and feature tests).
- Phase 92: Confession & Poll N+1 Removal & Full Schema.org JSON-LD / Sitemap / Feed Integration (`PollRepository::findByConfessionIds`, `PollService::getPollsForConfessions`, `PollConfessionHookListener` batch feed prefetching on `confession.feed_loaded`, `ConfessionSeoService` Schema.org `DiscussionForumPosting`/`BreadcrumbList`/`FAQPage` generator, sitemap & feed hook providers, `ConfessionPageController` SEO integration, and feature tests).
- Phase 93: Pagebuilder, Menu, Franchise Caching & Metadata (`LayoutDnd.js` / Sortable admin-only conditional asset isolation, `MenuRenderer::buildTreeForSlug` in-memory/cache store tree caching with `clearTreeCache`, `buildSiteNavigationSchema` for Schema.org `SiteNavigationElement`, `FranchiseProvider` sitemap hook for communities, `FranchisePageController` directory SEO and `ItemList` schema, and feature tests).
- Phase 94: `bin/console optimize` Expansion & Cross-Extension Warmup Hooks (`CacheOptimizer` `cache.warmup` and `cache.clear` hook integration, dynamic sitemap pre-generation in `SeoProvider`, RSS 2.0 & JSON Feed 1.1 feed warmup in `FeedProvider`, and CLI test suite verification).
- Phase 95: Complete QA gate verification across all 192 tests (737,504 assertions), PHPStan Level Max (0 errors across 1021 files), PHP-CS-Fixer clean formatting, zero comments enforced across codebase.

---

## [2.0.0] - 2026-10-29

### Added

- Phase 73–74: Aligned fallback `resources/views/layout.twig` with CSRF meta tag, `asset_styles`/`asset_scripts` CSP nonces, dynamic locale, flash banner, and `#toastNotice`; added `docs/PLATFORM_SERVICES.md` and `docs/PLATFORM_EXTENSIONS.md` specifications; injected `fallbackView` in `ErrorHandlingMiddleware`; replaced hardcoded `'fa-*'` icon literals across PHP with backed `AdminIcon`, `ConfessionIcon`, and `*Route::icon()` enums enforced by `IsolationAndOrmArchitectureTest`.
- Phase 75: Added Core Asynchronous Queue & Task Scheduler (`app/Queue/*`, `app/Scheduling/*` — `QueueInterface`, `JobHandlerInterface`, `JobRegistryInterface`, `DatabaseQueue`, `RedisQueue`, `SyncQueue`, `QueueWorker`, `SchedulerInterface`, `CronExpression`, `QueueJob`/`FailedJob` ORM entities & repositories, `2026_10_28_000001_create_queue_tables.php`, and CLI `queue:work`, `queue:retry`, `queue:failed`, `queue:prune`, and `schedule:run` commands).
- Phase 76: Added Asynchronous AI Moderation execution mode (`AimoderationExecutionMode::{SYNC,ASYNC}`, `AimoderationScreenJob`, `HookName::CONTENT_SCREEN_RESOLVED` callback dispatch, and `ConfessionAdminService::applyScreenResolution()`).
- Phase 77: Added Pre-Deployment Optimizer & Cache Warmup (`CacheWarmerInterface`, `CacheOptimizer`, and `OptimizeCommand` supporting `bin/console optimize`, `bin/console cache:warmup`, and `bin/console optimize:clear` across 6 cache artifacts).
- Phase 78: Added Dynamic Admin Dashboard Widget Hook (`HookName::ADMIN_DASHBOARD_WIDGETS`, `DashboardWidget` DTO, RBAC-filtered widget aggregation in `AdminDashboardService`, `themes/admin-default/views/admin/dashboard.twig`, and KPI widget listeners across extensions).
- Phase 79: Added Media Library Extension (`extensions/media` — `vendor/media`) with 4 `md_*` tables/entities/repositories, EXIF/APP1 metadata-stripping `MediaImageProcessor`, `GenerateMediaVariantsJob`, `MediaOptionsSource` (`media.items`), and localized Admin Panel (`/en/admin/media`, `/tr/yonetim/medya`).
- Phase 80: Added Notification Center Extension (`extensions/notification` — `vendor/notification`) with `HookName::NOTIFICATION_DISPATCH`, 3 `nt_*` tables/entities/repositories, ETag-aware unread JSON feed (`/en/notifications/feed`), user mute preferences, `NotificationBell.js`, and localized Admin Broadcast Manager (`/en/admin/notifications`, `/tr/yonetim/bildirimler`).
- Phase 81: Added Two-Factor Authentication Extension (`extensions/two-factor` — `vendor/two-factor`) with `HookName::AUTH_CHALLENGE`, `SessionKey::AUTH_PENDING_USER`, 3 `tf_*` tables/entities/repositories, RFC 6238 TOTP (`TotpCipher`) with `sodium_crypto_secretbox` encrypted secrets at rest and `last_used_window` replay protection, single-use Argon2id recovery codes, challenge UI (`/en/two-factor/challenge`), and Admin Policy & Reset Manager (`/en/admin/two-factor`, `/tr/yonetim/iki-asamali-dogrulama`).
- Phase 82: Added Backup & Recovery Extension (`extensions/backup` — `vendor/backup`) with 2 `bk_*` tables/entities/repositories, Sodium-encrypted (`sodium_crypto_secretbox`) NDJSON + manifest `ZipArchive` exporter (`BackupService`), `ScheduledBackupTask` (`backup.scheduled`) with automatic retention pruning, and localized Admin Backup Manager (`/en/admin/backups`, `/tr/yonetim/yedekler`).

---

## [1.11.0] - 2026-10-28

### Added

- Phase 72: Expanded Appearance Widget (`theme-widget.twig`, `ThemeToggle.js`) to 4 tabs (`surface`, `accent`, `font`, `layout`) with self-hosted `Caveat` handwriting font (`caveat-latin.woff2`, `caveat-latin-ext.woff2`), `header`/`sidebar` navigation modes, `single`/`double`/`triple` column layouts, Cookie + `localStorage` persistence, admin default theme appearance manager (`ThemePreferenceService`, `UpdateThemeSettingsRequest`, `RouteName::ADMIN_THEME_SETTINGS`, `admin/themes.twig`), storage cache persistence (`storage/cache/*.json`), and CSRF slot tree caching (`pb_slot_tree:`).

---

## [1.10.0] - 2026-10-26

### Added

- Phase 65–66: Seeded default `admin:admin` administrator account in `CoreDatabaseSeeder`, added username/email login resolution (`UserRepository::findByEmail`, `LoginRequest`), self-hosted `Outfit` variable font (`outfit-latin.woff2`, `outfit-latin-ext.woff2`), and configured `--font-family-admin: "Outfit"` across admin themes.
- Phase 67: Added session flash messaging (`SessionKey::{FLASH_MESSAGE,FLASH_TYPE}`, `SessionInterface::{flash,pullFlash}`, `TwigRenderer::setFlashProvider()`) and `JsonResponder::respondOrRedirect()` HTML PRG vs JSON API content negotiation across all core and extension controllers.
- Phase 68: Added optional `label` and `error` support to `resources/views/components/form/{input,textarea,select}.twig`, admin topbar `EN`/`TR` locale switcher, responsive mobile off-canvas admin sidebar drawer + `.admin-sidebar-backdrop`, semantic `.admin-alert-*` variants, enhanced `admin-ocean` theme styling, `ConfessionAdmin.js`, and `PollWidget.js` voted icon toggles.
- Phase 69: Added `PermissionRepository::findAllOrdered()`, `RoleRepository::revokePermission()` (`POST .../roles/revoke` UI), user role badges & audit log timestamps in core admin views, full confession body in the admin moderation queue, `recent_hits` table in `wordfilter-admin.twig`, clickable `target_url` links in `report-admin.twig`, Reject action + applicant details in `franchise-admin.twig`, and `WidgetTabs` binding in `pagebuilder_prop_field.twig`.
- Phase 70: Added missing Font Awesome icon glyphs (`icons.css`), `.user-profile`/`.badge`/`.alert`/`.toast-notice`/`.pb-*` grid & `.mobile-drawer-footer` styles, flash alert banner & `#toastNotice` in `themes/default/views/layout.twig`, distinct story mood gradients in `stories-stage.css`, Share & Bookmark actions in `confession-detail-card.twig`, toast notifications in `ConfessionActions.js`, and `Escape`/`ArrowLeft`/`ArrowRight` keyboard controls in `StoryCarousel.js`.
- Phase 71: Added database indexes on `audit_logs` (`user_id`, `event`), `rp_cases` (`status`, `max_severity`), `sh_names` (`gender`, `is_active`, `popularity_rank`), and `sh_ships` (`status`, `vote_count`), and added `EntityQuery::{whereNull,whereNotNull}()`.

### Fixed

- Phase 67: Fixed `ErrorHandlingMiddleware::wantsHtml()` on non-GET form submissions, prefixed foreign key target tables via `SiteContextInterface::prefixTable()` in `SchemaBuilder`/`TableBlueprint::foreign()`, wired `RouteName::ABOUT` to `SystemController::home`, included `ConfessionStatus::FEATURED` in public confession feeds/stories/search, fixed `franchise-directory.twig` layout inheritance (`layout.twig`), and fixed `tabs.twig` `loop.first` active fallback.

### Security

- Phase 67 & 71: Made wordfilter hit counter increments (`WordfilterTermRepository::incrementHitCount()`) and franchise single-use SSO token consumption (`FranchiseTokenRepository::consumeUnused()`) atomic at the SQL level, and capped `FranchiseHeaderListener` community switcher query via SQL `LIMIT 12`.

---

## [1.9.0] - 2026-10-26

### Added

- Phase 57: Added standalone Admin Panel Login screen (`RouteName::{ADMIN_LOGIN,ADMIN_LOGIN_ACTION,ADMIN_LOGOUT}` — `/en/admin/sign-in`, `/tr/yonetim/oturum-ac`) rendered via `components/admin/auth-shell.twig` and `components/admin/login-card.twig` (`AdminAuthController`, `AdminAuthService`) without public site `header`/`footer` or admin `sidebar`/`topbar`, verifying `PermissionKey::ADMIN_ACCESS` and remaining accessible even when member login is disabled.
- Phase 57: Added independent member registration and member login toggles (`ConfigKey::{AUTH_ALLOW_REGISTRATION,AUTH_ALLOW_LOGIN}`, `HookName::{AUTH_BEFORE_REGISTER,AUTH_BEFORE_LOGIN}`) in `UserService` and persistent `au_settings` table (`AuthTable::SETTINGS`, `AuthSetting`, `AuthSettingRepository`, `AuthAccessGateListener`, `UpdateAuthSettingsRequest`) + Admin Panel settings view (`AuthRoute::{ADMIN_INDEX,ADMIN_SETTINGS}`) in `extensions/auth` (`vendor/auth`).
- Phase 57: Extracted reusable appearance switcher partial (`themes/default/views/partials/theme-widget.twig`) and refactored `themes/default/views/errors/error.twig` & `resources/views/errors/error.twig` so `401`, `403`, `404`, `429`, and `500` error pages render standalone without site `header`, `footer`, or navigation menus while preserving full `themes/default` surface/accent theme support.
- Phase 58: Normalized `$_FILES` (both single and nested multi-file upload trees) into PSR-7 `UploadedFileInterface` instances inside `HttpFactory::fromGlobals()`.
- Phase 59: Added `RouterInterface::matchOrNull(HttpMethod $method, string $path): ?RouteMatch` so `HttpKernel`, `LocaleResolver`, `RateLimitMiddleware`, and `AuthorizationMiddleware` share a single route-matching pass without duplicate regex scans or duplicate 404 logs, and passed `RouteDefinition::$group` to `MiddlewareRegistry::buildPipeline()` so `MiddlewareGroup::API` routes skip web-only `CsrfMiddleware`.
- Phase 60: Added `FileCache::pruneExpired(): int` and probabilistic garbage collection for expired file cache entries, and enabled `REDIS_LIVE_TESTS=1` in CI.
- Phase 62: Added `SqlOperator::LIKE`, atomic `QueryBuilder::increment()` / `EntityQuery::increment()`, and nested transaction support in `ConnectionManager::transaction()`.

### Changed

- Phase 57: Unified visual tokens and component styles between `themes/admin-default`, `themes/admin-ocean`, `extensions/franchise`, and `themes/default` (`--accent-subtle`, `--accent-border`, `--surface-subtle`, `--surface-glass`, `--radius-card`, `--shadow-card`).
- Phase 58: Aligned Nginx `client_max_body_size 10m;` with `php.ini` (`post_max_size = 10M`) and removed dead `/upload` location blocks in `docker/nginx/default.conf` and `deploy/hosting/nginx.vps.conf`.
- Phase 61: Cached asset SHA-384 SRI and SHA-256 version digests in `AssetLoader` (`self::$digestCache`), prioritized active theme assets in `AssetLoader::resolveAssetFile()`, and shared `assets_dist` volume between `php` and `nginx` in `docker-compose.prod.yml`.
- Phase 62–63: Replaced read-modify-save counter updates in `ConfessionRepository`, `CommentRepository`, `PollRepository`, `PollOptionRepository`, `ShipPairRepository`, and `AimoderationUsageRepository` with atomic SQL increments inside transactions, replaced PHP-side 200-row keyword scanning in `ConfessionRepository::findMatchingKeywordIds()` with SQL `LIKE` queries, and capped synchronous HTTP timeouts in `AimoderationService`/`AiProviderClient`.

### Security

- Phase 59: Generated `request_id` at the start of `ErrorHandlingMiddleware::process()`, upgraded scheme on `X-Forwarded-Proto: https` from trusted proxies in `SecurityHeadersMiddleware`, re-resolved `user_locale` via `LocaleResolverInterface` in `AuthenticationMiddleware`, and extended `RateLimitMiddleware::isAuthRoute()` to cover standalone admin login (`RouteName::ADMIN_LOGIN_ACTION`).
- Phase 60: Replaced fallback password in `FranchiseProvisioner` with `bin2hex(random_bytes(16))` and isolated live `RedisCache` keys and `clear()` operations per multisite `SiteContext`.

---

## [1.8.0] - 2026-10-25

### Added

- Phase 52: Added domain-free core multisite infrastructure (`SiteContextInterface`, `SiteContext`) with automatic `ConnectionManager::table()` & `SchemaBuilder` table prefixing (`s{siteId}_`) and global unprefixed table pinning (`pinGlobalTable()`), `RedisCache`/`FileCache` `cacheNamespace()` isolation, `Uploader` `uploadSubdir()` isolation, `ConfigKey::TRUSTED_HOSTS` wildcard host matching (`*.itirof.com`), `HookName::SITE_RESOLVE` filter hook in `HttpKernel::handle()`, and `"scope": "platform"|"site"` two-stage boot in `ExtensionRuntime`.
- Phase 53–56: Created Franchise / Subdomain Network extension (`extensions/franchise` — `vendor/franchise`, `"scope": "platform"`) with 4 unprefixed global master tables (`fr_sites`, `fr_applications`, `fr_tokens`, `fr_settings`), `SiteResolveListener`, `FranchiseHeaderListener`, `SubdomainValidator`, `FranchiseProvisioner` (idempotent `s{id}_` core + site-extension migration, seeding, and owner account provisioning), network mode setup wizard ("Do you want a general confession system on the root domain?" -> `general_hub` vs `directory_only`), public community directory & subdomain application portal (`/tr/topluluklar`, `/en/communities`), master admin override (suspend `503`, close `410`, edit, and 60-second single-use host-bound operator SSO), and wildcard subdomain deployment guides (`docs/DOCKER.md`, `docs/HOSTING.md`).

---

## [1.7.0] - 2026-10-25

### Added

- Phase 45: Added core content screening pipeline (`ScreeningDecision`, `ContentScreeningSubject`, `ContentScreeningResult`, `HookName::CONTENT_SCREEN`, `ContentScreenerInterface`, `ContentScreener`) and SSRF-guarded JSON POST client (`HttpClientInterface::postJson()`, `HttpClient::allowHost()`).
- Phase 46: Integrated `ContentScreenerInterface` into `ConfessionService::create()` and `CommentService::create()` (`REJECTED` -> `422` localized feedback, `FLAGGED` -> `PENDING`), added action hook points (`confession.card.actions`, `confession.detail.actions`, `comment.item.actions`), and added `ConfessionReportTargetListener` (`report.target.resolve`, `report.target.moderate`).
- Phase 47: Created Banned Word Filter extension (`extensions/wordfilter` — `vendor/wordfilter`) with 3 fluent `wf_*` tables (`wf_terms`, `wf_settings`, `wf_hits`), Turkish/diacritic/leet/separator `TermNormalizer`, `WordfilterScreenListener` (`HookName::CONTENT_SCREEN` priority `10`), and localized Admin Panel (`/tr/yonetim/yasakli-kelimeler*`, `/en/admin/word-filter*`).
- Phase 48: Created Multi-Provider AI Moderation extension (`extensions/aimoderation` — `vendor/aimoderation`) with 3 fluent `am_*` tables (`am_settings`, `am_verdicts`, `am_usage`), 6 AI provider adapters (`DeepSeek`, `OpenAI`, `xAI Grok`, `Mistral`, `Anthropic Claude`, `Google Gemini`), environment-only API keys (`AI_MODERATION_*_API_KEY`), verdict caching, daily cap & failure policy (`allow`/`flag`/`reject`), and localized Admin Panel (`/tr/yonetim/yapay-zeka-moderasyonu*`, `/en/admin/ai-moderation*`).
- Phase 49: Created Content Reporting extension (`extensions/report` — `vendor/report`) with 5 fluent `rp_*` tables (`rp_categories`, `rp_category_translations`, `rp_cases`, `rp_entries`, `rp_settings`), decoupled `report.target.resolve`/`report.target.moderate` filter hooks, report trigger buttons & modal (`ReportActionHookListener`, `ReportModalHookListener`, `ReportDialog.js`), auto-hide threshold, and localized Admin Panel (`/tr/yonetim/raporlar*`, `/en/admin/reports*`).
- Phase 50: Created Curated Name Ship extension (`extensions/ship` — `vendor/ship`) with 4 fluent `sh_*` tables (`sh_names`, `sh_ships`, `sh_votes`, `sh_settings`), 1,000 popular male + 1,000 popular female curated first-name catalogs (`ShipMaleNamesCatalog`, `ShipFemaleNamesCatalog`, strictly forbidding surnames and free-text names), public Ship page (`/tr/shipler`, `/en/ships`), Pagebuilder components (`ship-board`, `sidebar-ship-card`), `ShipActions.js`, `ShipReportTargetListener`, and localized Admin Panel (`/tr/yonetim/shipler*`, `/en/admin/ships*`).

---

## [1.6.1] - 2026-10-25

### Fixed

- Resolved duplicate ES module network requests in `assets/src/js/loader.js` by matching loaded `<script type="module" src="...">` URLs with `?v=` query parameters, and scoped admin theme CSS/JS assets (`ThemeManager::activateAdmin()`) to `condition: 'admin'` (`HttpKernel::dispatchRoute()`).
- Normalized `variant` and `size` classes in `resources/views/components/form/button.twig` (`btn-primary`, `btn-ghost`, `btn-sm`), added accessible `aria-label` attributes to custom combobox triggers (`resources/views/components/form/select.twig` & `UiSelect.js`) and password toggles (`UiInput.js`), and added missing Font Awesome 6 Free glyph variables (`.fa-bullhorn`, `.fa-thumbtack`, `.fa-globe`, `.fa-bell`, `.fa-compress`, `.fa-circle-question`, `.fa-check-to-slot`, `.fa-chart-pie`, `.fa-square-poll-vertical`, `.fa-square-poll-horizontal`) to `themes/default/assets/dist/css/icons.css`.
- Added `ReactionType::BOOKMARK` (`ReactionService::toggle()`) so bookmarking no longer alters `upvote_count`, persisted reaction states across reloads and components (`ConfessionActions.js`, `StoryCarousel.js`), added full UTF-8 Turkish keyword search (`ConfessionRepository::findMatchingKeywordIds()`), and implemented AJAX form submission with inline feedback banners and CSRF token synchronization (`ConfessionActions.js`, `CsrfGuard::verifyRequest()`).
- Fixed mobile header overlap, locale switcher (`TR`/`EN`), `Ctrl+K` search shortcut (`DialogModal.js`), dynamic category tab feed counter (`WidgetTabs.js`), Story Stage pause/play/fullscreen/hold controls (`StoryCarousel.js`), KVKK Data Matrix purpose/status badge columns (`FaqService::getKvkkMatrixRows()`), localized error messages (`ErrorHandlingMiddleware`), `RedisCache::clear()` fallback when `FLUSHDB` is disabled, and `AuthPortalController` localized route URLs.

---

## [1.6.0] - 2026-10-25

### Added

- Phase 41: Added dedicated "İtiraf Et" (Submit Confession) page (`ConfessionRoute::SUBMIT`, `/tr/itiraf-et`, `/en/write-confession`) with Pagebuilder slots (`confession.submit.top`, `confession.submit.main`, `confession.submit.sidebar`), updated header CTA button links, added poll hook points (`confession.composer.fields`, `confession.created`, `confession.card.poll`, `confession.detail.poll`), and expanded the Appeal Petition (`itiraz-kaldirma`) form to 15 fields (`AppealTargetType`, `AppealUrgency`, `AppealRequestedAction`, `AppealNotificationChannel`, `applicant_full_name`, `contact_phone`, `content_url`, `evidence_reference`, `good_faith_declared`).
- Phase 42: Created `extensions/poll` (`vendor/poll`) with 5 fluent `SchemaBuilder` tables (`pl_polls`, `pl_poll_translations`, `pl_poll_options`, `pl_poll_option_translations`, `pl_poll_votes`), Pagebuilder components `sidebar-poll-card` and `forum-poll-board` with `page_scope` visibility (`all`, `home`, `submit`, `detail`, `appeal`, `kvkk`), inline confession composer/card/detail poll integration, `POST /tr/anketler/oy-ver` voting endpoint (`PollWidget.js`), `LayoutService::ensureSlotNode()`, and Admin Poll Management panel (`/tr/yonetim/anketler`, `/en/admin/polls`).
- Phase 43: Created `extensions/announcement` (`vendor/announcement`) with 2 fluent `SchemaBuilder` tables (`an_announcements`, `an_announcement_translations`), Pagebuilder components `announcement-banner` and `sidebar-announcement-card` strictly adhering to the theme color tokens across all 4 surface modes and 5 accent palettes, configurable `placement` (`banner`, `sidebar`, `both`) and `page_scope` (`all`, `home`, `submit`, `detail`, `appeal`, `kvkk`), dismissible banner persistence (`AnnouncementBar.js`), and Admin Announcement Management panel (`/tr/yonetim/duyurular`, `/en/admin/announcements`).

---

## [1.5.0] - 2026-10-25

### Added

- Phase 37: Upgraded centralized UI Component Library (`resources/views/components/form/*` — `ui_select`, `ui_input`, `ui_textarea`, `ui_checkbox`, `ui_button`) to render custom-styled, interactive shells (`.ui-select-shell[data-module="UiSelect"]` with visually-hidden `.ui-select-native`, custom `.ui-select-trigger` combobox, floating `.ui-select-popover`, optional `.ui-select-search-input`, and `.ui-select-option` items with `fa-solid fa-check`; `.ui-input-shell[data-module="UiInput"]` with contextual Font Awesome leading icons, password show/hide toggle, search clear button, and number `-`/`+` steppers; `.ui-textarea-shell[data-module="UiTextarea"]` with live character counter; `.ui-check-shell` with custom `.ui-check-box` and `.ui-switch-track`).
- Phase 38: Added `themes/default/assets/dist/css/ui-controls.css` and ES modules `themes/default/assets/dist/modules/{UiSelect,UiInput,UiTextarea}.js`, registered them in `themes/default/theme.json` (inherited automatically by `themes/admin-default` and `themes/admin-ocean`), added all admin/UI Font Awesome glyph variables to `themes/default/assets/dist/css/icons.css`, and eliminated competing native `input`/`select`/`textarea` selectors across theme and extension stylesheets.
- Phase 39: Added `UiComponentLibraryFeatureTest` and strengthened `CodebaseArchitectureTest` to verify custom `.ui-*-shell` rendering across `themes/default`, `themes/admin-default`, and extensions.
- Phase 40: Executed live headless Chromium E2E verification across `/tr/itiraflar`, `/tr/itiraz-kaldirma`, `/tr/giris`, `/en/admin/dashboard`, and `/en/admin/users`, and updated `HttpFactory::fromGlobals()` to include scheme and host when resolving relative `REQUEST_URI`s.

---

## [1.4.0] - 2026-10-25

### Added

- Phase 31: Separated route slugs into dedicated `routes.php` files (`resources/lang/{en,tr}/routes.php` and `extensions/*/resources/lang/{en,tr}/routes.php`), added `FileConfig::ADMIN_DIR` / `ConfigKey::ADMIN_DIR` / `LangKey::ROUTE_ADMIN` child route mounting (`RouteDefinition::$isAdmin`, `RouteDefinition::$pageName`, `Router::adminRoutes()`), and implemented `AdminSidebarState` (`expanded`, `icons`, `collapsed`), `AdminNavGroup`, `AdminPageName`, `AdminNavItem`, `AdminNavigationRegistry`, and `AdminSidebarRenderer` (`{{ admin_sidebar(page_name, sidebar_state) }}`) with RBAC filtering (`AuthorizerInterface::can()`) and strict `pageName` active matching.
- Phase 32: Created `themes/admin-default` (`"parent": "default"`, sharing `tokens.css`, `base.css`, `icons.css`, and `ThemeToggle.js` for 100% visual & color parity across `light`, `dark`, `midnight`, and `ocean`), 3 modular admin CSS files (`admin-shell.css`, `admin-sidebar.css`, `admin-components.css`), `AdminSidebar.js` ES module (3-state sidebar switcher with `localStorage` persistence), 16 reusable `components/admin/*.twig` components, and `resources/views/components/form/button.twig` (`ui_button`).
- Phase 33: Implemented core Admin Panel controllers, services, DTOs, and views (`AdminDashboardController`, `AdminExtensionController`, `AdminThemeController`, `AdminAccessController`, `AdminDashboardService`, `AdminAccessService`) mounted under `ADMIN_DIR` (`/en/admin/*` and `/tr/yonetim/*`).
- Phase 34: Wired dynamic extension admin attachment in `MenuProvider`, `PagebuilderProvider`, and `ConfessionProvider` (`AdminNavItem` registration on `boot` and automatic removal in `ExtensionRegistrar::detach()`), and refactored all extension admin views to extend `components/admin/shell.twig` with defined `pageName`s.
- Phase 35: Added secondary pluggable admin theme `themes/admin-ocean` (`"parent": "admin-default"`) and `ThemeManager::{activateAdmin, activeAdminTheme, activeAdminManifest, discoverThemes}` (`ConfigKey::VIEW_ADMIN_THEME`) supporting unlimited custom admin themes.
- Phase 36: Added full unit, feature, translation-parity, and architecture test coverage for the Admin Panel (`AdminNavigationAndSidebarRendererTest`, `AdminPanelCoreFeatureTest`, `ExtensionAdminAttachmentFeatureTest`, `AdminMultiThemeFeatureTest`).

---

## [1.3.0] - 2026-10-25

### Added

- Phase 28: Dynamic confession feed filtering (`?category=`, `?tag=`, `?page=`), collision-safe `serial_code`/`slug` generation across soft deletes (`ConfessionRepository::nextSerialNumber()`), detail view counter (`ConfessionRepository::incrementViewCount()`), `SettingService::flushViewCache()` invalidation on domain writes, and appeal status lookup by `TRK-YYYY-XXXXXX` tracking code (`GET /appeal-removal?tracking_code=...` and `POST /appeal-removal/status`).
- Phase 29: Confession Moderation & Admin Panel (`ConfessionAdminService`, `ConfessionAdminController`, `pages/admin.twig`, `ModerateConfessionRequest`, `ModerateCommentRequest`, `ResolveAppealRequest`, `UpdateConfessionSettingRequest`) with 5 permission-gated localized routes (`confession.view`, `confession.moderate`, `confession.settings`), `moderation.require_approval` queue toggle, and `SecurityEvent::EXTENSION_ACTION` audit logs.
- Phase 30: Ready-to-attach `extensions/auth` (`vendor/auth`) authentication portal plugin (status: `available`, inactive by default) wrapping core `UserService`, `AuthServiceInterface`, `PasswordResetService`, and `EmailVerificationService` with `auth-card` component, 3 localized GET views (`login`, `register`, `forgot-password`), and 6 POST action endpoints.

---

## [1.2.1] - 2026-10-25

### Changed

- Phase 27: Enforced strict core, default-theme, and cross-extension isolation (`ExtensionRegistrar` dynamic PSR-4/component/asset registration, `IsolationAndOrmArchitectureTest`) and 100% 1:1 Table-Entity-Repository ORM discipline across all 31 tables.

---

## [1.2.0] - 2026-10-25

### Added

- Phase 20: Fluent chainable `SchemaBuilder::create($table)->id()->foreignId()->boolean()->index()->foreign()->build()` without raw SQL, `ThemeManager` auto-registration of active theme chain `assets.css` and `assets.js` into `AssetLoaderInterface`, Twig `asset_styles()` and `asset_scripts()` helpers, and `HookName::COMPONENT_DATA` filter hook in `LayoutRenderer`.
- Phase 21: `extensions/confession` (`vendor/confession`) with 15 backed enums, fluent 16-table migration (`cf_*`), 16 Active-Record entities, 10 repositories with eager loading, and `ConfessionDatabaseSeeder` (`tr`/`en`).
- Phase 22: Confession Request/Response DTOs, 7 domain services (`ConfessionService`, `StoryService`, `CommentService`, `ReactionService`, `AppealService`, `FaqService`, `SettingService`), `CategoryOptionsSource`, `FaqGroupOptionsSource`, and `ConfessionComponentDataListener` on `HookName::COMPONENT_DATA`.
- Phase 23: `themes/default` (`vendor/default-theme`) 11 modular CSS files (`tokens`, `base`, `icons`, `layout`, `hero-stories`, `cards-feed`, `widgets-sidebar`, `forms-composer`, `detail-comments`, `legal-appeal`, `utilities-responsive`), self-hosted icons, and 6 ES module JS files (`ThemeToggle`, `StoryCarousel`, `WidgetTabs`, `ConfessionActions`, `DialogModal`, `FaqAccordion`) published with SRI `sha384` hashes.
- Phase 24: `themes/default` layout shell (`layout.twig` and `partials/{header,footer,confession-card,comment-item}.twig`), 18 Pagebuilder component Twig templates (`22` total registered in `theme.json`), and 100% `en`/`tr` translation parity.
- Phases 25–26: `ConfessionPageController` (`home`, `detail`, `appeal`, `kvkk`), `ConfessionActionController` (`storeConfession`, `storeComment`, `toggleReaction`, `storeAppeal`), `ConfessionMenuAndLayoutSeeder` (4 menus + 11 published Pagebuilder slot trees), localized page/action routes, and full `v1.2.0` architecture/security/localization audit.

---

## [1.1.0] - 2026-10-24

### Added

- Phase 13: Runtime extension bootstrap (`ExtensionRegistrar`, `ExtensionRuntime::bootAttached()` with `FAILED` isolation), theme parent-chain activation at boot from `view.active_theme`, `ExtensionDependencyGuard` on lifecycle operations, and generic core additions (`HookName::LAYOUT_SLOT`, `SecurityEvent::EXTENSION_ACTION`, `CacheKey::COMPONENTS`, `TableBlueprint::longText()`).
- Phase 14: Theme component contract (`PropType`, `PropDefinition`, `ComponentDefinition`, `ComponentManifestValidator`, `ThemeManager::activeComponents()` parent-to-child merge, `ThemeComponentRegistry` with `CacheKey::COMPONENTS` caching, `PropOptionsSourceInterface`), `themes/default` components (`heading`, `text`, `button`, `card`), and fixture themes `alpha`/`beta`.
- Phase 15: `extensions/menu` (`vendor/menu`) with `menus`, `menu_items`, `menu_item_translations` tables, `MenuTreeService` (reparenting, reordering, cycle prevention, depth limit 5, transactions), `MenuTargetValidator` (`route`, internal `path`, `https`-only `external` with `rel="noopener noreferrer"`), `MenuRenderer`, `MenuOptionsSource`, `menu` component, and 9 admin form routes (`menu.view`, `menu.manage`).
- Phase 16: `extensions/pagebuilder` (`vendor/pagebuilder`) backend with `pb_layouts` and `pb_layout_versions` tables, `PagebuilderPrimitives` (`container`, `row`, `column`, `section`), `PropValueCoercer`, `NodeTreeValidator` (8-depth, 300-node, 512 KB limits), `NodeTreeMover`, `LayoutService` (optimistic lock `409`, transactional publish, rollback, `EXTENSION_ACTION` audit logs), `LayoutRenderer` (2-tier `CacheKey::VIEW` slot cache, `<= 2` cold queries, `0` cached queries), `LayoutSlotListener` on `layout.slot`, and `MissingComponentReporter`.
- Phase 17: Pagebuilder Form Builder with 12 permission-gated `WEB` routes (`pagebuilder.view`, `pagebuilder.edit`, `pagebuilder.publish`), strict Request/Response DTOs, `LayoutEditorService`, `PagebuilderAdminController`, Twig prop-form generation per `PropType` with locale tabs (`en`/`tr`), and draft preview isolation.
- Phase 18: Drag-and-drop and keyboard reordering with vendored, pinned SortableJS `1.15.6` (`sha384-HZZ/fukV+9G8gwTNjN7zQDG0Sp7MsZy5DDN6VfY3Be7V9dvQpEpR2jF2HlyFUUjU`), `LayoutDnd.js` ES module driven by `data-*` attributes and `X-CSRF-Token`, `Alt + Arrow` keyboard navigation, and `aria-live="polite"` announcements.
- Phase 19: Full `docs/SECURITY.md` hardening verification, query budget and cache invalidation verification, and `v1.1.0` release.

---

## [1.0.0] - 2026-10-24

### Added

- Phase 0: Repository bootstrap, `FileConfig`, Docker stack (`nginx`, `php-fpm`, `mariadb`, `redis`, `phpmyadmin`), PHPStan (`level: max`), PHP-CS-Fixer (`@PER-CS2.0`), PHPUnit suites, and `CodebaseArchitectureTest`.
- Phase 1: `Application` kernel, PSR-11 `Container` (autowiring, singletons, factories, tags, `call()`, circular dependency detection), `ProviderRegistry`, `FileLoader`, `EnvironmentLoader`, `ConfigRepository`, PSR-3 `Logger` with secret masking, and `ErrorHandler`.
- Phase 2: PSR-7/17 HTTP messages, `Router` with localized route compilation, `MiddlewarePipeline`, `MiddlewareRegistry`, `RequestDtoFactory`, Response DTOs, `JsonResponder`, and `HttpKernel`.
- Phase 3: `ConnectionManager` with query counter, `QueryBuilder`, `SchemaBuilder`, `MigrationRunner`, `SeederRunner`, chainable Active-Record/Repository ORM (`BaseEntity`, `EntityQuery`, `EntityCollection`, `Relation`), and core entities (`User`, `Role`, `Permission`, `AuditLog`, `PasswordResetToken`).
- Phase 4: `Translator` (`en` and `tr` catalogs with 100% `LangKey` parity), `LocaleResolver`, `LocaleMiddleware`, `LocalizedDate`, `Formatter`, and `TwigRenderer` with autoescape and template namespace resolution.
- Phase 5: `SupportRegistry`, `Sanitizer`, `Slugger`, `Seo`, `Uploader` (MIME sniffing, allow-list, outside web root), `HttpClient` (SSRF and DNS rebinding protection), and `RedirectGuard`.
- Phase 6: `RedisCache` (host/locale-scoped PSR-16), `SessionManager` (strict mode, regeneration, timeouts), `CsrfGuard`, `RateLimiter`, `AuditLogger`, `AuthService` (Argon2id), `PasswordResetService`, `EmailVerificationService`, and security middlewares (`SecurityHeadersMiddleware`, `SessionMiddleware`, `RateLimitMiddleware`, `CsrfMiddleware`, `AuthenticationMiddleware`).
- Phase 7: Default-deny RBAC `Authorizer` with cached permissions, privilege escalation prevention, ownership/IDOR checks, `AuthorizationMiddleware`, and `UserController`/`UserService`.
- Phase 8: `HookDispatcher` (priority-ordered actions and filters, failure isolation, extension listener detachment) and Twig `hook()` function integration.
- Phase 9: `ManifestValidator` (manifest schema + SHA-256/HMAC-SHA256 package integrity verification), `ThemeManager`, `ExtensionManager` (`install`, `attach`, `detach`, `uninstall`), `themes/default`, and `extensions/example`.
- Phase 10: `AssetLoader` (topological dependency sorting, circular dependency detection, versioned URLs, `sha384-` SRI hashes, CSP `nonce`, conditional page/extension loading) and `assets/{src,dist}` (`loader.js`, `ConfirmDelete.js`, `app.css`).
- Phase 11: `ConsoleKernel`, `bin/console`, and CLI commands (`migrate`, `migrate:rollback`, `db:seed`, `cache:clear`, `route:list`, `extension:install`, `extension:attach`, `extension:detach`, `extension:uninstall`, `make:entity`, `make:service`, `make:extension`).
- Phase 12: Full `docs/SECURITY.md` hardening verification, dependency audit, performance verification, and `v1.0.0` release.
