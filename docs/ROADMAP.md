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

- [ ] PSR-16 `CacheInterface` over Redis with `CacheKey` enum and host/locale isolation
- [ ] Redis session handler with secure cookie flags and ID regeneration
- [ ] CSRF guard and middleware
- [ ] Authentication service, Argon2id hashing, rehash on login
- [ ] Rate limiter and middleware
- [ ] Security headers middleware including CSP
- [ ] Password reset and email verification flows as services
- [ ] Audit log of security events

**Done when:** all items in `docs/SECURITY.md` that apply to the core are implemented and have tests.

---

## Phase 7 — RBAC

- [ ] Tables: `roles`, `permissions`, `role_permissions`, `user_roles`
- [ ] `PermissionKey` enum and registry
- [ ] `Authorizer` service and authorization middleware
- [ ] Redis permission cache with invalidation
- [ ] Ownership (object-level) checks helper

**Done when:** permission checks are default-deny, cached, and verified by IDOR and privilege-escalation tests.

---

## Phase 8 — Hook System

- [ ] `HookDispatcher` with actions, filters, priorities
- [ ] `HookName` enum registry
- [ ] Twig `hook()` function with escaping rules
- [ ] Failure isolation and logging

**Done when:** a test listener changes output at a hook point without touching core or theme files.

---

## Phase 9 — Extension and Theme Engine

- [ ] Manifest schema and validator
- [ ] Lifecycle: install, uninstall, attach, detach, update
- [ ] Dependency and version checks
- [ ] Extension routes, middleware, permissions, migrations, translations, assets registration
- [ ] Theme loader, parent themes, template override order
- [ ] Package integrity and signature verification
- [ ] A neutral sample extension and sample theme (no domain features)

**Done when:** the sample extension attaches and detaches cleanly, adds output at a theme hook point, and leaves no residue after uninstall.

---

## Phase 10 — Asset Loader

- [ ] PHP `AssetLoader` with dependency order, versioning, SRI, defer/async
- [ ] `loader.js` module loader driven by `data-*` attributes
- [ ] Build pipeline producing `assets/dist`
- [ ] Conditional loading per page and extension

**Done when:** pages load only needed assets, with no inline literal text in JavaScript.

---

## Phase 11 — CLI and Scaffolding

- [ ] `bin/console` with command registry
- [ ] Migration, seed, cache, route, and extension commands
- [ ] `make:*` generators that produce compliant files (typed, no comments, with tests)

**Done when:** generated code passes all quality gates untouched.

---

## Phase 12 — Hardening and First Release

- [ ] Full pass over every class in `docs/SECURITY.md`
- [ ] Dependency audit and image scan
- [ ] Performance review (query counts, cache hit rates)
- [ ] Documentation review against the code
- [ ] Version tag and `CHANGELOG.md` update

**Done when:** all gates are green, no open security findings remain, and `MEMORY.md` matches the code.

---

## After the Core

Domain products such as blogs, forums, or shops are built as separate extensions and themes on top of the finished core. They never add domain logic to the core.
