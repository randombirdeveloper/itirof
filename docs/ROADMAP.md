# Roadmap

Ordered build phases for the framework. Agents work phase by phase and **do not start a phase before the previous one meets its Definition of Done**. Each completed item is checked here, recorded in `MEMORY.md`, and committed.

The core stays domain-agnostic. Example products (blog, forum, and so on) are future extensions and are outside this roadmap's core scope.

---

## Phase 0 — Repository and Infrastructure Bootstrap

- [x] Initialize git, `.gitignore`, `.editorconfig`
- [x] `composer.json` with PSR-4 autoload (`App\`) and scripts: `test`, `analyse`, `style`, `audit`
- [x] Docker setup: nginx, php-fpm, mariadb, redis, phpMyAdmin (dev profile) — `docs/DOCKER.md`
- [x] `.env.example` without secrets and without comments
- [x] PHPStan (max level), PHP-CS-Fixer (PER 2.0), PHPUnit or Pest configured
- [x] Architecture tests: no comments, no raw SQL, `strict_types`, layer rules, file length
- [x] CI pipeline running tests, analysis, style, and `composer audit`
- [x] `FileConfig` with path constants

**Done when:** `docker compose up` works, all quality gates run green on an empty project, `MEMORY.md` is current.

---

## Phase 1 — Kernel

- [x] PSR-11 container with autowiring, interface bindings, singletons, tagged services, and circular dependency detection
- [x] Service providers and provider registry with auto-discovery
- [x] Environment and typed configuration (`ConfigKey` enum)
- [x] `FileLoader` with `realpath` and allowed-root checks
- [x] Error handler with typed exceptions carrying `LangKey`
- [x] PSR-3 logger with `LogChannel` enum and secret masking
- [x] Base enums: `HttpStatus`, `LogChannel`, `ConfigKey`, `Environment`

**Done when:** the application boots, resolves services, and logs through the container with full test coverage of the kernel.

---

## Phase 2 — HTTP Foundation

- [x] PSR-7 and PSR-17 implementation or vetted library integration
- [x] Front controller `public/index.php`
- [x] Router with route compilation and cache
- [x] PSR-15 pipeline and middleware auto-scan with `#[MiddlewareMeta]`
- [x] Active/inactive middleware state
- [x] Request DTO factory with validation attributes
- [x] Response DTO base, Mappers, and JSON/view responders
- [x] Localized 404 and error responses

**Done when:** a sample route passes through the pipeline, is validated by a DTO, and returns a Response DTO, covered by feature tests.

---

## Phase 3 — Database and ORM

- [x] Connection manager (PDO, prepared statements only, strict mode)
- [x] `QueryBuilder` and `SchemaBuilder`
- [x] Migration runner with up and down
- [x] `BaseEntity` with `find`, `findAll`, `findBy`, `where`, `orderBy`, `with`, `save`, `update`, `delete`, `paginate`, `count`
- [x] Attributes: `#[Table]`, `#[Fillable]`, `#[Hidden]`
- [x] Relations: has one, has many, belongs to, belongs to many
- [x] Eager loading without N+1; lazy loading support
- [x] Soft delete, timestamps, optimistic locking
- [x] Repository base and `EntityCollection`
- [x] Seeders
- [x] `TableName` and column enums

**Done when:** entities persist and load through the chain API, migrations run forward and back, and a query counter test proves no N+1 on eager loads.

---

## Phase 4 — i18n and View

- [x] `Translator`, translation file loader, `LangKey` enums
- [x] `LocaleResolver` with the documented order
- [x] Localized, lockable routes — `docs/I18N.md`
- [x] Twig integration with `t()`, `route()`, `csrf()`, `asset()`, `hook()` functions
- [x] `LocalizedDate` and `Formatter`
- [x] Missing-key test across all locales

**Done when:** the same page renders in at least two locales with localized slugs, and a locked route keeps its slug language.

---

## Phase 5 — Support Services

- [x] `SupportRegistry` and auto-discovery
- [x] `Sanitizer`
- [x] `Uploader` with MIME, extension, size, and storage-outside-web-root rules
- [x] `Seo` (meta, canonical, hreflang, sitemap hooks)
- [x] `Slugger`
- [x] `HttpClient` with host allow-list and SSRF/DNS-rebinding protection
- [x] `RedirectGuard` for internal-only and allow-listed redirects

**Done when:** every service is reachable through the registry, contract-based, and security-tested.

---

## Phase 6 — Security Core

- [x] PSR-16 `CacheInterface` over Redis with `CacheKey` enum and host/locale isolation
- [x] Redis session handler with secure cookie flags and ID regeneration
- [x] CSRF guard and middleware
- [x] Authentication service, Argon2id hashing, rehash on login
- [x] Rate limiter and middleware
- [x] Security headers middleware including CSP
- [x] Password reset and email verification flows as services
- [x] Audit log of security events

**Done when:** all items in `docs/SECURITY.md` that apply to the core are implemented and have tests.

---

## Phase 7 — RBAC

- [x] Tables: `roles`, `permissions`, `role_permissions`, `user_roles`
- [x] `PermissionKey` enum and registry
- [x] `Authorizer` service and authorization middleware
- [x] Redis permission cache with invalidation
- [x] Ownership (object-level) checks helper

**Done when:** permission checks are default-deny, cached, and verified by IDOR and privilege-escalation tests.

---

## Phase 8 — Hook System

- [x] `HookDispatcher` with actions, filters, priorities
- [x] `HookName` enum registry
- [x] Twig `hook()` function with escaping rules
- [x] Failure isolation and logging

**Done when:** a test listener changes output at a hook point without touching core or theme files.

---

## Phase 9 — Extension and Theme Engine

- [x] Manifest schema and validator
- [x] Lifecycle: install, uninstall, attach, detach, update
- [x] Dependency and version checks
- [x] Extension routes, middleware, permissions, migrations, translations, assets registration
- [x] Theme loader, parent themes, template override order
- [x] Package integrity and signature verification
- [x] A neutral sample extension and sample theme (no domain features)

**Done when:** the sample extension attaches and detaches cleanly, adds output at a theme hook point, and leaves no residue after uninstall.

---

## Phase 10 — Asset Loader

- [x] PHP `AssetLoader` with dependency order, versioning, SRI, defer/async
- [x] `loader.js` module loader driven by `data-*` attributes
- [x] Build pipeline producing `assets/dist`
- [x] Conditional loading per page and extension

**Done when:** pages load only needed assets, with no inline literal text in JavaScript.

---

## Phase 11 — CLI and Scaffolding

- [x] `bin/console` with command registry
- [x] Migration, seed, cache, route, and extension commands
- [x] `make:*` generators that produce compliant files (typed, no comments, with tests)

**Done when:** generated code passes all quality gates untouched.

---

## Phase 12 — Hardening and First Release

- [x] Full pass over every class in `docs/SECURITY.md`
- [x] Dependency audit and image scan
- [x] Performance review (query counts, cache hit rates)
- [x] Documentation review against the code
- [x] Version tag and `CHANGELOG.md` update

**Done when:** all gates are green, no open security findings remain, and `MEMORY.md` matches the code.

---

## Phase 13 — Runtime Bootstrap Foundation (Core)

Detailed steps: `docs/PAGEBUILDER.md` §6.

- [x] Extract `ExtensionRegistrar` from `ExtensionManager`; lifecycle tests stay untouched and green
- [x] `ExtensionRuntime` boots `ATTACHED` extensions on every HTTP and console start; failures are isolated and flagged `FAILED`
- [x] Theme chain activated at boot from `view.active_theme`
- [x] `ExtensionDependencyGuard`: dependencies must be attached; dependents block detach and uninstall
- [x] Generic additions: `HookName::LAYOUT_SLOT`, `SecurityEvent::EXTENSION_ACTION`, `CacheKey::COMPONENTS`, `TableBlueprint::longText()`, `LangKey` cases
- [x] `docs/EXTENSIONS.md` manifests synced with the validators

**Done when:** an extension attached through the CLI works in a separate HTTP request, and all previous tests are green unchanged.

---

## Phase 14 — Theme Component Contract (Core)

- [x] `PropType`, `ComponentDefinition`, `PropDefinition`, `ComponentManifestValidator`, `components` in theme manifests
- [x] `ThemeManager::activeComponents()` merges the parent chain
- [x] `ThemeComponentRegistry` with extension registration, theme-over-extension precedence, cache under `CacheKey::COMPONENTS`
- [x] `PropOptionsSourceInterface` for `choice` props
- [x] `themes/default` components `heading`, `text`, `button`, `card` with views and i18n labels
- [ ] Fixture themes `alpha` and `beta`

**Done when:** switching between two fixture themes changes the registry output, with no pagebuilder code in the core.

---

## Phase 15 — Menu Extension

- [ ] `extensions/menu`: entities, repositories, `MenuTreeService` (reparent, reorder, cycle and depth limits), target validation
- [ ] `menu` component and options source registered in provider `boot`
- [ ] Admin forms with permissions `menu.view`, `menu.manage`, CSRF, audit
- [ ] `en` and `tr` translations; attach and detach leave no residue

**Done when:** menus render through the `menu` component and detach removes routes, hooks, and the component.

---

## Phase 16 — Pagebuilder Backend

- [ ] `extensions/pagebuilder`: `pb_layouts`, `pb_layout_versions`, dependency on Menu
- [ ] Primitives `container`, `row`, `column`, `section`
- [ ] `NodeTreeValidator`, `NodeTreeMover`, `LayoutService` (draft, publish, rollback, optimistic lock, audit)
- [ ] `LayoutRenderer` and `LayoutSlotListener` on `layout.slot`; render cache; missing-component handling

**Done when:** a published layout renders on two themes, invalid trees are rejected, and query budgets in `docs/PAGEBUILDER.md` §8 hold.

---

## Phase 17 — Pagebuilder Form Builder

- [ ] Routes with per-route permissions `pagebuilder.view`, `pagebuilder.edit`, `pagebuilder.publish`
- [ ] Prop forms generated from component schemas; locale tabs for translatable props; preview of the draft
- [ ] Add, edit, move, delete nodes by forms only; publish and rollback
- [ ] `en` and `tr` for every builder string

**Done when:** an administrator manages a layout with forms only; unauthorized, CSRF-less, and stale-version requests are rejected.

---

## Phase 18 — Drag and Drop (SortableJS)

- [ ] Extension JS module delivery verified; SortableJS vendored, pinned, SRI, version and hash in `MEMORY.md`
- [ ] `LayoutDnd.js` driven by `data-*`; moves use the same server move service as forms
- [ ] Keyboard moves, `aria-live` announcements, touch support
- [ ] Documented architecture-test exclusion limited to the vendor directory

**Done when:** nested moves work by pointer, touch, and keyboard and every move passes the server validator.

---

## Phase 19 — Menu and Pagebuilder Hardening

- [ ] Full `docs/SECURITY.md` pass over both extensions and the runtime bootstrap
- [ ] Query count and cache invalidation review
- [ ] Uninstall behavior documented; `CHANGELOG.md`, `MEMORY.md`, and docs match the code

**Done when:** all gates are green and no open findings remain.

---

## After the Core

Domain products such as blogs, forums, or shops are built as separate extensions and themes on top of the finished core. They never add domain logic to the core.
