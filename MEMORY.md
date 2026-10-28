# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Detailed split sections live in `docs/memory/inventory.md`, `docs/memory/testing.md`, and `docs/memory/decisions.md`.

- **Last updated:** 2026-10-28
- **Current roadmap phase:** Phase 72 complete (Appearance Widget 4-Tab Expansion, Self-Hosted `Caveat` Handwriting Font, Sidebar/Header Navigation, 1/2/3 Column Layouts, Admin Default Theme Settings & SSR Cookie Persistence — `v1.11.0`)
- **Last commit:** `HEAD`

## 1. Project Summary

Domain-agnostic PHP framework (`app/framework`, root namespace `App\`). No fixed orientation (not a blog, forum, shop, or CMS). All domain features are extensions; all visual output is a theme. Governing rules: `agent.md`.

## 2. Stack and Versions

| Component | Version | Notes |
|---|---|---|
| PHP / MariaDB / Redis | PHP `8.5.11` CLI (`8.4.1-fpm-alpine3.20`), MariaDB `11.4.4`, Redis `7.4.1` | Strict PSR-4 (`App\`) + dynamic `Extensions\*` |
| Twig / Composer | Twig `v3.30.0` (autoescape on), Composer `2.10.3` | Zero inline styles/scripts (`data-*` only) |
| QA Suite | PHPUnit `12.5.40` (`146` tests, `609,211` assertions), PHPStan `2.3.1` (`level: max`), PHP-CS-Fixer `v3.75.0` (`@PER-CS2.0`) | Zero errors, zero warnings |

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel`, `app/Console`, `app/Config`, `app/Contracts`, `app/Attributes`, `app/Exceptions`, `app/Logging` | Core container, providers, CLI, config, contracts, attributes, exceptions, PSR-3 logger | active |
| `app/Http`, `app/Database`, `app/I18n`, `app/View`, `app/Assets`, `app/Hooks`, `app/Extensions`, `app/Cache`, `app/Support`, `app/Security` | PSR-7/17 router/middleware, fluent ORM/`SchemaBuilder`, i18n, Twig/`ui_*` components, assets, hooks, extension/theme managers, cache, security | active |
| `app/Controllers`, `app/Services`, `app/Repositories`, `app/Entities`, `app/DTO`, `app/Mappers`, `app/Enums`, `app/Middleware` | Core HTTP/ORM/Security/Admin pipeline (`AdminAuthController`, `AdminAuthService`, `AdminDashboardController`, `AdminExtensionController`, `AdminThemeController`, `AdminAccessController`, `ThemePreferenceService`) | active |
| `extensions/`, `themes/`, `docs/memory/` | `extensions/{example,auth,menu,pagebuilder,confession,poll,announcement,wordfilter,aimoderation,report,ship,franchise}`, `themes/{default,admin-default,admin-ocean}`, split memory files | active |

## 4–7. Layer, Enum, Entity & Route Inventory

See [`docs/memory/inventory.md`](docs/memory/inventory.md) for the full Layer Map (§4), Enum Inventory (§5), Entities and Tables (§6 — `39` tables), and Routes (§7).

## 8. Middleware

`MiddlewareName::{ERROR_HANDLING(10), SECURITY_HEADERS(20), LOCALE(30), SESSION(40), RATE_LIMIT(50), CSRF(60), AUTHENTICATION(70), AUTHORIZATION(80), LOGGING(90)}` — all active.

## 9. Extensions, Themes, Hooks

| Item | Type | Status | Summary |
|---|---|---|---|
| `themes/default` | Public Theme (`vendor/default-theme`) | active | 4-tab Appearance Widget (`partials/theme-widget.twig`): 4 surface modes (`light`, `dark`, `midnight`, `ocean`), 5 accents (`crimson`, `blue`, `emerald`, `cyan`, `amber`), 2 font styles (`dynamic` `Outfit` vs `handwriting` self-hosted `Caveat`), 2 navigation modes (`header` vs `sidebar`), and 3 column layouts (`single`, `double`, `triple`) with Cookie + `localStorage` persistence and reset button (`[data-theme-reset]`) |
| `themes/admin-default` & `themes/admin-ocean` | Admin Themes (`vendor/admin-default-theme`, `vendor/admin-ocean-theme`) | active / available | Inherit `themes/default` tokens/base/icons/ui-controls/theme-variants + `ThemeToggle.js` for 100% color & style parity; Default Theme Appearance & Layout manager in `admin/themes.twig` (`RouteName::ADMIN_THEME_SETTINGS`) |
| `extensions/auth` | Auth Portal (`vendor/auth`) | available | Public auth portal (`auth-card`) + `au_settings` (`AuthSetting`, `AuthSettingRepository`, `AuthAccessGateListener`) + Admin Portal (`/en/admin/auth-portal`, `/tr/yonetim/uyelik-sistemi`) to toggle member registration/login without blocking Admin Login |
| `extensions/{example,menu,pagebuilder,confession,poll,announcement,wordfilter,aimoderation,report,ship,franchise}` | Domain & Platform Extensions | active / available | Full details in [`docs/memory/inventory.md`](docs/memory/inventory.md) |

## 10. i18n & 11. FileConfig Constants

- Supported locales: `en` (`Locale::EN`) and `tr` (`Locale::TR`) with 100% key parity across `resources/lang/{en,tr}/*.php`, `extensions/*/resources/lang/{en,tr}/{ext,routes}.php`, and `themes/*/resources/lang/{en,tr}/theme.php`.
- `FileConfig` constants pair with `ConfigKey` (`ADMIN_DIR`, `VIEW_ADMIN_THEME`, `VIEW_THEME_DEFAULTS`, `AUTH_ALLOW_REGISTRATION`, `AUTH_ALLOW_LOGIN`, etc.).

## 12. Test Inventory & 13. Architectural Decisions

See [`docs/memory/decisions.md`](docs/memory/decisions.md) and [`docs/memory/testing.md`](docs/memory/testing.md) (`146` tests, `609,211` assertions).

## 14. Open Tasks & 15. Known Issues

- **Open Tasks:** None. Docker environment, database migrations, comprehensive seeders, all 12 attached extensions, and asset pipelines are fully operational.
- **Known Issues:** None.

## 16. Assumptions & Security Notes

- Strict CSP (`style-src 'self'; font-src 'self'; script-src 'self' 'nonce-...'`): zero inline styles or scripts anywhere; dynamic state uses `data-*` (`dataset`).
- Closing member registration or member login (`ConfigKey::AUTH_ALLOW_REGISTRATION`, `ConfigKey::AUTH_ALLOW_LOGIN`, `HookName::AUTH_BEFORE_REGISTER`, `HookName::AUTH_BEFORE_LOGIN`) never blocks standalone Admin Panel login (`RouteName::ADMIN_LOGIN` / `AdminAuthService`).

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24..25 | Phases 0–56 (`v1.0.0`..`v1.8.0`): Core framework, fluent ORM/`SchemaBuilder`, `menu`, `pagebuilder`, `confession`, `auth`, `poll`, `announcement`, `wordfilter`, `aimoderation`, `report`, `ship`, `franchise`, `themes/{default,admin-default,admin-ocean}`, UI Component Library, 217-item Security Audit | `app/*`, `extensions/*`, `themes/*`, `tests/*`, `docs/*` | `3491372`..`3b64234` |
| 2026-10-26 | Phase 57: Standalone Admin Login Card (`/en/admin/sign-in`, `/tr/yonetim/oturum-ac`), Standalone `401`/`403`/`404`/`429`/`500` Error Pages without header/footer, Independent Member Registration & Login Toggles (`au_settings`, `AuthAccessGateListener`), and Full Admin/Default Theme Unification | `app/*`, `resources/*`, `themes/{default,admin-default,admin-ocean}/*`, `extensions/{auth,franchise}/*`, `tests/*`, `MEMORY.md`, `CHANGELOG.md` | `35f3915` |
| 2026-10-26 | Phase 58: Recursive PSR-7 `$_FILES` normalization in `HttpFactory::fromGlobals()` (`UploadedFileInterface` trees) and Nginx `client_max_body_size 10m` alignment with `php.ini` | `app/Http/Message/HttpFactory.php`, `docker/nginx/default.conf`, `deploy/hosting/nginx.vps.conf`, `tests/Unit/Http/Psr7MessageAndRouterTest.php`, `MEMORY.md` | `7509bce` |
| 2026-10-26 | Phase 59: Single-pass route resolution (`RouterInterface::matchOrNull()`), `MiddlewareGroup` pipeline filtering, early `request_id`/`X-Forwarded-Proto`/`user_locale` handling, and route-aware `RateLimitMiddleware` covering `RouteName::ADMIN_LOGIN_ACTION` | `app/Contracts/RouterInterface.php`, `app/Http/Routing/Router.php`, `app/Kernel/HttpKernel.php`, `app/I18n/LocaleResolver.php`, `app/Middleware/{ErrorHandlingMiddleware,SecurityHeadersMiddleware,RateLimitMiddleware,AuthenticationMiddleware,AuthorizationMiddleware}.php`, `tests/Feature/{Http/HttpPipelineFeatureTest,Security/SecurityPipelineFeatureTest}.php`, `MEMORY.md` | `8e74ffe` |
| 2026-10-26 | Phase 60: Cryptographically random fallback password in `FranchiseProvisioner`, live `RedisCache` multisite `clientKey` isolation & scoped `clear()`, `FileCache::pruneExpired()` garbage collection, and CI `REDIS_LIVE_TESTS` | `extensions/franchise/src/Services/FranchiseProvisioner.php`, `app/Cache/{RedisCache,FileCache}.php`, `.github/workflows/ci.yml`, `tests/Unit/Support/SiteContextTest.php`, `MEMORY.md` | `56e5629` |
| 2026-10-26 | Phase 61: `AssetLoader` in-memory `digestCache` (single disk read/hash for SRI + version query param), active-theme-first asset resolution, and shared `assets_dist` volume in `docker-compose.prod.yml` | `app/Assets/AssetLoader.php`, `docker-compose.prod.yml`, `tests/Unit/Assets/AssetLoaderTest.php`, `MEMORY.md` | `6b86283` |
| 2026-10-26 | Phase 62: Nested transaction support & `PDOException` wrapping in `ConnectionManager`, atomic `QueryBuilder`/`EntityQuery::increment()`, transactional atomic counters across `confession`, `poll`, and `ship`, and SQL `SqlOperator::LIKE` keyword matching | `app/Database/{ConnectionManager,QueryBuilder}.php`, `app/Entities/EntityQuery.php`, `app/Enums/SqlOperator.php`, `extensions/{confession,poll,ship}/*`, `tests/Integration/Database/OrmAndMigrationsIntegrationTest.php`, `MEMORY.md` | `306c11b` |
| 2026-10-26 | Phase 63: Cap synchronous HTTP timeout in `AimoderationService`/`AiProviderClient` (`<= 5s` primary, `<= 3s` distinct fallback) and make daily usage counter increments atomic in `AimoderationUsageRepository` | `extensions/aimoderation/src/Services/{AimoderationService,AiProviderClient}.php`, `extensions/aimoderation/src/Repositories/AimoderationUsageRepository.php`, `MEMORY.md` | `21b6a81` |
| 2026-10-26 | Phase 64: Clean up redundant prototype backups (`designitiraf/backup`), modernize `README.md` (`v1.9.0`), and update `CHANGELOG.md` & `MEMORY.md` | `README.md`, `CHANGELOG.md`, `MEMORY.md` | `9aa4c6a` |
| 2026-10-26 | Phase 65: Seed `admin:admin` administrator account in `CoreDatabaseSeeder`, support username/email lookup in `UserRepository::findByEmail` and `LoginRequest`, add CSRF fields to admin login/logout forms, and redirect `/yonetim` & `/admin` to login when unauthenticated with `401` unauthorized page fallback | `app/Controllers/Admin/AdminDashboardController.php`, `app/DTO/Request/LoginRequest.php`, `app/I18n/LocaleResolver.php`, `app/Repositories/UserRepository.php`, `database/seeders/CoreDatabaseSeeder.php`, `themes/{admin-default,admin-ocean}/*`, `tests/*`, `MEMORY.md` | `f33f923` |
| 2026-10-26 | Phase 66: Self-host `Outfit` variable font (`outfit-latin.woff2`, `outfit-latin-ext.woff2`) and configure `--font-family-admin: "Outfit"` across `.theme-admin` and `.admin-shell` in `admin-shell.css` | `themes/admin-default/assets/dist/css/admin-shell.css`, `themes/{admin-default,default}/assets/dist/webfonts/outfit-*.woff2`, `assets/src/fonts/outfit-*.woff2`, `public/assets/dist/*`, `tests/Feature/Admin/AdminMultiThemeFeatureTest.php`, `MEMORY.md` | `f93855d` |
| 2026-10-26 | Phase 67: Add session flash messaging (`SessionInterface::flash`/`pullFlash`), `JsonResponder::respondOrRedirect` content negotiation across core & extension controllers, multisite FK table prefixing in `SchemaBuilder`/`TableBlueprint`, `RouteName::ABOUT` HTML rendering, `ConfessionStatus::FEATURED` feed visibility, atomic `WordfilterTermRepository::incrementHitCount`, and `franchise-directory.twig`/`FranchiseActions.js` fixes | `app/*`, `extensions/*`, `public/assets/dist/*`, `MEMORY.md` | `aef5343` |
| 2026-10-26 | Phase 68: Add optional `label`/`error` support to `ui_input`/`ui_textarea`/`ui_select`, fix `tabs.twig` `loop.first` active logic, add admin topbar locale switcher, mobile off-canvas sidebar drawer + backdrop, semantic `.admin-alert-*` & `admin-ocean` styles, `ConfessionAdmin.js`, and `PollWidget.js` voted icon toggle | `resources/views/components/form/*`, `themes/{admin-default,admin-ocean}/*`, `extensions/{confession,poll}/*`, `public/assets/dist/*`, `MEMORY.md` | `22268e7` |
| 2026-10-26 | Phase 69: Add `PermissionRepository::findAllOrdered()`, `RoleRepository::revokePermission()`, user role badges & audit log timestamps in core admin views, full confession body in moderation queue, `recent_hits` table in `wordfilter-admin.twig`, `timeout_seconds` max cap (`5`) in `aimoderation-admin.twig`, `target_url` links in `report-admin.twig`, localized active/inactive status in `ship-admin.twig`, Reject application action in `franchise-admin.twig`, and `WidgetTabs` binding in `pagebuilder_prop_field.twig` | `app/*`, `themes/admin-default/*`, `extensions/{confession,wordfilter,aimoderation,report,ship,franchise,pagebuilder}/*`, `MEMORY.md` | `fe6406e` |
| 2026-10-26 | Phase 70: Add missing Font Awesome icon glyphs (`icons.css`), `.user-profile`/`.badge`/`.alert`/`.toast-notice`/`.pb-*` grid & `.mobile-drawer-footer` styles, flash alert banner & `#toastNotice` in `layout.twig`, mobile drawer footer in `header.twig`, distinct story mood gradients in `stories-stage.css`, Share/Bookmark buttons in `confession-detail-card.twig`, toast feedback in `ConfessionActions.js`, and `Escape`/`ArrowLeft`/`ArrowRight` keyboard controls in `StoryCarousel.js` | `themes/default/*`, `extensions/confession/*`, `public/assets/dist/*`, `MEMORY.md` | `1ec4823` |
| 2026-10-26 | Phase 71: Add DB indexes (`audit_logs`, `rp_cases`, `sh_names`, `sh_ships`), add `EntityQuery::whereNull()`/`whereNotNull()`, replace static `ShipName`/`ShipSetting` calls in repositories, add SQL `limit` parameter to `FranchiseService::listSites()` (`FranchiseHeaderListener` `limit: 12`), and make SSO token consumption atomic via `FranchiseTokenRepository::consumeUnused()` | `app/Entities/EntityQuery.php`, `database/migrations/*`, `extensions/{report,ship,franchise}/*`, `MEMORY.md`, `CHANGELOG.md` | `66d663a` |
| 2026-10-26 | Add Mandatory Code Self-Inquiry Gate (`agent.md` §3, §24.1, §27, §28) requiring every added/modified piece of code to be verified for necessity, cleanliness, dynamism/openness to change, optimization, conciseness, and OOP/MVC/SOLID compliance | `agent.md`, `docs/memory/decisions.md`, `MEMORY.md` | `9ef8696` |
| 2026-10-26 | Phase 72: Expand Appearance Widget (`theme-widget.twig`, `ThemeToggle.js`) to 4 tabs (`surface`, `accent`, `font`, `layout`) with self-hosted `Caveat` handwriting font (`caveat-latin.woff2`, `caveat-latin-ext.woff2`), `header`/`sidebar` navigation modes, `single`/`double`/`triple` column layouts, Cookie + `localStorage` persistence, admin default theme appearance manager (`ThemePreferenceService`, `UpdateThemeSettingsRequest`, `RouteName::ADMIN_THEME_SETTINGS`, `admin/themes.twig`), SSR cookie resolution (`TwigRenderer`), and duplicate `.toast-notice` CSS cleanup in `base.css` | `app/*`, `config/app.php`, `resources/*`, `themes/{default,admin-default}/*`, `assets/src/fonts/*`, `public/assets/dist/*`, `tests/Feature/Admin/AdminMultiThemeFeatureTest.php`, `docs/memory/inventory.md`, `MEMORY.md` | `HEAD` |
| 2026-10-28 | Docker bootstrap, storage user alignment (UID 10001), cold boot & component validation optimizations, Nginx 120s timeout, phpunit force in-memory SQLite isolation, all 12 extensions attached and seeded with 58 tables, static assets published, all QA architecture tests clean | `app/Assets/AssetLoader.php`, `app/Extensions/ComponentManifestValidator.php`, `app/Extensions/ThemeComponentRegistry.php`, `app/I18n/Translator.php`, `docker-compose.override.yml`, `docker/nginx/default.conf`, `phpunit.xml`, `MEMORY.md` | `9c17129` |
| 2026-10-28 | Fix BuildKit corrupted cache leases (`docker builder prune -a -f`), memoize extension manifests & slugs in `ExtensionRegistrar`, hint i18n namespaces in `Translator`, memoize view paths & theme context, enable Twig auto-reload cache in `storage/cache/twig`, tune `opcache.revalidate_freq = 2` | `app/*`, `docker-compose.override.yml`, `docker/php/php.dev.ini`, `public/.user.ini`, `MEMORY.md` | `bf88325` |
| 2026-10-28 | Fix `8081` Docker `502 Bad Gateway` / 52s latency by disabling `open_basedir` in `docker/php/php.dev.ini` to restore PHP `realpath_cache` on Windows bind mounts (`4096K`/`600s`), precompute `allowedRoots` in `FileLoader`, resolve `theme.*` & normalized `ext.*` namespaces directly in `Translator::resolveKey()`, cache `FranchiseSettingRepository::allAsMap()`, defer hook listener resolution in `ConfessionProvider`/`PollProvider`/`ShipProvider`, align `deploy/hosting/user.ini` with `public/.user.ini`, and remove stale `$themeContextCache` in `TwigRenderer` | `docker/php/php.dev.ini`, `deploy/hosting/user.ini`, `app/Config/{FileConfig,FileLoader,EnvironmentLoader}.php`, `app/Assets/AssetLoader.php`, `app/Extensions/{ComponentManifestValidator,ExtensionRegistrar,ThemeComponentRegistry}.php`, `app/Http/Routing/Router.php`, `app/I18n/Translator.php`, `app/View/TwigRenderer.php`, `extensions/franchise/src/Repositories/FranchiseSettingRepository.php`, `extensions/{confession,poll,ship}/*Provider.php`, `MEMORY.md` | `9a9e204` |
| 2026-10-28 | Eliminate browser refresh bind-mount I/O latency (~1 min -> ~90ms) by persisting `FileLoader`, `AssetLoader` SRI/version digests, `Translator` catalogs, `ComponentManifestValidator` definitions, and Twig `FilesystemLoader` template path maps in `storage/cache/*.json` on the native Linux volume (with deferred `register_shutdown_function` writes), avoiding premature `ThemeComponentRegistry` rebuilds in `ExtensionRegistrar`, raising `opcache.revalidate_freq = 3600` & `realpath_cache_ttl = 86400` in `docker/php/php.dev.ini`, and scoping Nginx `limit_req` to `location = /index.php` with `204` `/favicon.ico` handling | `docker/php/php.dev.ini`, `docker/nginx/default.conf`, `deploy/hosting/nginx.vps.conf`, `app/Config/{FileConfig,FileLoader}.php`, `app/Assets/AssetLoader.php`, `app/I18n/Translator.php`, `app/View/TwigRenderer.php`, `app/Extensions/{ComponentManifestValidator,ExtensionRegistrar}.php`, `MEMORY.md` | `HEAD` |
