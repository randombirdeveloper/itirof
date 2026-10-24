# Framework

A secure, modular, domain-agnostic PHP framework. It does not ship a blog, forum, shop, or CMS. It ships the foundation those things are built on, and every product feature arrives as an **extension** rendered through a **theme**.

> Status: `v1.0.0` (All Roadmap Phases 0–12 complete). See `docs/ROADMAP.md`.

---

## Principles

- **Domain-agnostic core.** No product logic in the core, ever.
- **Everything is an extension.** Install, uninstall, attach, and detach without touching core or theme files.
- **Layered MVC.** Controller → Service → Repository → Entity, with Twig views.
- **ORM only.** Chainable entities (`find`, `findAll`, `save`, `update`, `delete`). No raw SQL.
- **Strict and typed.** `declare(strict_types=1)` everywhere, full type declarations, PHPStan at maximum level.
- **Nothing hardcoded.** Statuses are enums, text is i18n, paths come from `FileConfig`, JavaScript reads values from `data-*` attributes.
- **Security first.** Secure defaults, RBAC, CSRF, rate limiting, hardened PHP, patched dependencies.
- **Small files.** No file longer than 300 lines.
- **No comments.** Names and types carry the meaning.

---

## Technology

| Area | Choice |
|---|---|
| Language | PHP 8.4+ (PHP-FPM) |
| Database | MariaDB |
| Cache, sessions, rate limits | Redis |
| Templates | Twig |
| Autoloading | Composer, PSR-4, root namespace `App\` |
| Standards | PSR-1, 3, 4, 6, 7, 11, 15, 16, 17 and PER Coding Style 2.0 |
| Runtime | Docker (nginx, php-fpm, mariadb, redis, phpMyAdmin in dev) |

---

## Quick Start

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec php composer install
docker compose exec php php bin/console migrate
docker compose exec php php bin/console db:seed
docker compose exec php php bin/console route:list
docker compose exec php php bin/console cache:clear
```

Run the quality gates:

```bash
docker compose exec php composer test
docker compose exec php composer analyse
docker compose exec php composer style
docker compose exec php composer audit
```

Development tools (phpMyAdmin) only start with the `dev` profile:

```bash
docker compose --profile dev up -d
```

---

## Repository Layout

```
app/            Framework code (Kernel, Controllers, Services, Repositories, Entities, DTO, Enums, Middleware, Support)
config/         Configuration files
database/       Migrations and seeders
resources/      Translations and core views
themes/         Installed themes
extensions/     Installed extensions
assets/         Front-end sources (src) and builds (dist)
public/         Web root, front controller only
storage/        Logs, cache, uploads (outside the web root)
tests/          Unit, Integration, Feature, Architecture
docker/         Container configuration
docs/           Project documentation
agent.md        Rules for AI agents
MEMORY.md       Live project state
```

---

## Request Flow

```
Request → Middleware pipeline → Router → Controller → Service → Repository → Entity → MariaDB
                                              ↓
                                   Response DTO or View data → Twig → Response
```

Hooks fire at defined points in this flow so extensions can react or alter data without modifying core code.

---

## Documentation

| Document | Contents |
|---|---|
| `agent.md` | Binding rules for AI agents |
| `MEMORY.md` | Live project state and change log |
| `docs/ARCHITECTURE.md` | Layers, kernel, ORM, request lifecycle |
| `docs/CONVENTIONS.md` | Naming and code patterns with examples |
| `docs/ROADMAP.md` | Build phases and definitions of done |
| `docs/SECURITY.md` | Security policy and checklist |
| `docs/TESTING.md` | Testing strategy |
| `docs/EXTENSIONS.md` | Extensions, themes, hooks |
| `docs/I18N.md` | Localization and route localization |
| `docs/DOCKER.md` | Infrastructure |
| `CHANGELOG.md` | Release history |

---

## Working With AI Agents

Every agent reads `agent.md` and `MEMORY.md` before acting, follows the work loop (read memory, plan, implement, test, security check, update memory, commit), and commits after each completed operation.

---

## License

Not decided yet. Add a `LICENSE` file before the first public release.
