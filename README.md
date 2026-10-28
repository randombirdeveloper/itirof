<<<<<<< HEAD
# Framework

A secure, modular, domain-agnostic PHP framework. It does not ship a fixed blog, forum, shop, or CMS in core — it ships the foundation those systems are built on, and every domain feature arrives as a self-contained **extension** rendered through an inheritable **theme**.

> Status: `v1.9.0` (All Roadmap & Optimization Phases 0–64 complete). See `MEMORY.md` and `docs/ROADMAP.md`.

---

## Principles

- **Domain-agnostic core.** Zero product or business orientation in `app/`; all domain logic lives in `extensions/*`.
- **Everything is an extension.** Install, uninstall, attach, and detach extensions at runtime without touching core or theme files.
- **Layered MVC.** Controller → Service → Repository → Entity, with Twig views and reusable `ui_*` UI components.
- **Fluent ORM & SchemaBuilder only.** Chainable entities (`find`, `findAll`, `where`, `with`, `increment`, `save`, `update`, `delete`) and fluent migrations (`SchemaBuilder` + `TableBlueprint`). Zero raw SQL outside `app/Database/`.
- **Strict and typed.** `declare(strict_types=1)` everywhere, full type declarations, PHPStan at `level: max`.
- **Nothing hardcoded.** Statuses, columns, routes, hooks, and permissions are `BackedEnum` cases; text is localized (`en`/`tr`); paths come from `FileConfig`; JavaScript reads state from `data-*` attributes.
- **Security first.** Strict CSP with per-request nonces and SRI (`sha384`), RBAC, CSRF, route-aware rate limiting, SSRF protection, optimistic locking, and multisite tenant isolation (`SiteContext`).
- **Small files & zero comments.** Every source file is `<= 300` lines with zero comments.

---

## Technology

| Area | Choice |
|---|---|
| Language | PHP 8.4+ / 8.5 (PHP-FPM) |
| Database | MariaDB 11.4 (InnoDB, `utf8mb4_unicode_ci`) / SQLite in fast tests |
| Cache, sessions, rate limits | Redis 7.4 (multisite namespace isolated) + `FileCache` fallback with automatic GC |
| Templates & UI | Twig 3.30 (`autoescape: html`) + `ui_*` Accessible Component Library |
| Autoloading | Composer PSR-4 (`App\`) + runtime extension autoloading (`Extensions\*`) |
| Standards | PSR-1, 3, 4, 7, 11, 15, 16, 17, 18 and PER Coding Style 2.0 |
| Runtime | Docker (`nginx`, `php-fpm`, `mariadb`, `redis`, `phpMyAdmin` in `dev` profile) |

---

## Installed Themes & Extensions

- **Themes (`themes/`):**
  - `default` (`vendor/default-theme`): Public theme with 4 surface modes (`light`, `dark`, `midnight`, `ocean`) and 5 accent palettes (`crimson`, `blue`, `emerald`, `cyan`, `amber`).
  - `admin-default` (`vendor/admin-default-theme`) & `admin-ocean` (`vendor/admin-ocean-theme`): Standalone Admin Panel themes sharing full token and palette parity with `default`.
- **Extensions (`extensions/`):**
  - `example`, `auth`, `menu`, `pagebuilder`, `confession`, `poll`, `announcement`, `wordfilter`, `aimoderation`, `report`, `ship`, `franchise` (platform-scoped wildcard subdomain multisite network).

---

## Quick Start

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec php composer install
docker compose exec php php bin/console migrate
docker compose exec php php bin/console db:seed
docker compose exec php php bin/console assets:publish
docker compose exec php php bin/console route:list
docker compose exec php php bin/console cache:clear
```

Run the quality gates:

```bash
composer test
composer analyse
composer style
composer audit
```

Development tools (`phpMyAdmin`) start only with the `dev` profile:

```bash
docker compose --profile dev up -d
```

---

## Repository Layout

```
app/            Core framework (Kernel, Controllers, Services, Repositories, Entities, DTO, Enums, Middleware, Support)
config/         Environment-driven configuration files
database/       Core fluent migrations and seeders
resources/      Core translations (en/tr) and reusable Twig UI components (ui_*)
themes/         Public and Admin themes (default, admin-default, admin-ocean)
extensions/     Modular domain and platform extensions
assets/         Core front-end ES module sources and dist builds
public/         Web root (index.php front controller and published assets)
storage/        Logs, cache, and private uploads (outside web root)
tests/          Unit, Integration, Feature, and Architecture test suites
docker/         Hardened container configurations
deploy/         Production VPS and hosting configurations
docs/           Architecture, security, testing, i18n, and operational docs
agent.md        Binding engineering rules
MEMORY.md       Live project state
```

---

## Documentation

| Document | Contents |
|---|---|
| `agent.md` | Binding engineering rules and quality gates |
| `MEMORY.md` | Live project state, inventory links, and change log |
| `docs/ARCHITECTURE.md` | Layers, kernel, ORM, multisite isolation, request lifecycle |
| `docs/CONVENTIONS.md` | Naming and code patterns |
| `docs/ROADMAP.md` | Build phases and definitions of done |
| `docs/SECURITY.md` | Security policy, CSP, RBAC, and audit checklist |
| `docs/TESTING.md` | Testing strategy and architecture invariants |
| `docs/EXTENSIONS.md` | Extension, theme, component, and hook contracts |
| `docs/I18N.md` | Localization and route translation |
| `docs/DOCKER.md` | Container and wildcard subdomain infrastructure |
| `CHANGELOG.md` | Release history |

---

## License

MIT License. See `LICENSE`.

=======
# itiraf
It is a project which allowss users to share their confessions
>>>>>>> c8919a5afd2fd25fccfdda412a6ccb27d53690a4
