# MEMORY.md — Live Project State

> Read this file first on every command. Update it after every command. Split into `docs/memory/*.md` once it exceeds 300 lines.

- **Last updated:** 2026-10-24
- **Current roadmap phase:** Phase 0 — Repository and infrastructure bootstrap
- **Last commit:** initial bootstrap

---

## 1. Project Summary

Domain-agnostic PHP framework (`framework`, root namespace `App\`). No fixed orientation (not a blog, forum, shop, or CMS). All domain features are extensions; all visual output is a theme. Governing rules: `agent.md`.

---

## 2. Stack and Versions

| Component | Version | Notes |
|---|---|---|
| PHP | 8.4+ (running 8.5.11 CLI/FPM, pinned `8.4.1-fpm-alpine3.20` in Docker) | PHP-FPM only |
| MariaDB | `11.4.4` LTS | internal network only |
| Redis | `7.4.1-alpine3.20` | password protected |
| Twig | `^3.14` | autoescape on |
| phpMyAdmin | `5.2.1` | `dev` profile only |
| Composer | `2.10.3` | `composer audit` in CI |

Root namespace: `App\` (PSR-4).

---

## 3. Directory Map

| Path | Responsibility | Status |
|---|---|---|
| `app/Kernel` | Application boot, container, providers | planned |
| `app/Config` | `FileConfig`, config loaders | planned |
| `app/Contracts` | Layer and service interfaces | planned |
| `app/Controllers` | HTTP controllers | planned |
| `app/Services` | Business logic | planned |
| `app/Repositories` | Persistence | planned |
| `app/Entities` | ORM entities | planned |
| `app/DTO` | Request and Response DTOs | planned |
| `app/Mappers` | Entity to DTO mappers | planned |
| `app/Enums` | All enums | planned |
| `app/Middleware` | PSR-15 middleware | planned |
| `app/Support` | Sanitizer, LocalizedDate, Uploader, Seo, Slugger, Formatter, HttpClient | planned |
| `app/Extensions` | Extension and theme manager | planned |
| `extensions/` | Installed extensions | planned |
| `themes/` | Installed themes | planned |
| `resources/lang`, `resources/views` | Translations, core views | planned |
| `assets/src`, `assets/dist` | Front-end sources and builds | planned |
| `database/migrations`, `database/seeders` | Schema and seed data | planned |
| `storage/` | Logs, cache, uploads outside web root | active |
| `tests/` | Unit, Integration, Feature, Architecture | planned |
| `docker/` | Container configuration | planned |
| `public/` | Web root, front controller only | planned |

---

## 4. Layer Map

| Layer | Classes |
|---|---|
| Controllers | none yet |
| Services | none yet |
| Repositories | none yet |
| Entities | none yet |
| Request DTOs | none yet |
| Response DTOs | none yet |
| Mappers | none yet |

---

## 5. Enum Inventory

| Enum | Cases | Used in |
|---|---|---|
| none yet | | |

---

## 6. Entities and Tables

| Entity | Table | Relations | Eager/Lazy choice |
|---|---|---|---|
| none yet | | | |

---

## 7. Routes

| Name (enum) | Locales and slugs | Locked locale | Middleware | Controller |
|---|---|---|---|---|
| none yet | | | | |

---

## 8. Middleware

| Name | Priority | Group | Active |
|---|---|---|---|
| none yet | | | |

---

## 9. Extensions, Themes, Hooks

| Item | Type | Status | Hook points or hooks used |
|---|---|---|---|
| none yet | | | |

---

## 10. i18n

| Key group | File | Locales complete |
|---|---|---|
| none yet | | |

Supported locales: `en` (default, `Locale::EN`), `tr` (`Locale::TR`).

---

## 11. FileConfig Constants

| Constant | Resolves to |
|---|---|
| none yet | |

---

## 12. Test Inventory

| Test | Type | Behavior covered |
|---|---|---|
| none yet | | |

---

## 13. Architectural Decisions

| Date | Decision | Reason |
|---|---|---|
| 2026-10-24 | Framework is domain-agnostic; features ship as extensions | Keeps the core reusable for any product |
| 2026-10-24 | Layers: Controller, Service, Repository, Entity, View | Enforces separation of concerns |
| 2026-10-24 | Active-record style entities delegating to repositories | Required `->save()`, `->find()` chain with testable persistence |
| 2026-10-24 | Argon2id for password hashing | Current best practice |
| 2026-10-24 | PHP-FPM only, hardened `php.ini` | Closes PHP-CGI and web shell attack surface |
| 2026-10-24 | Entity metadata through PHP attributes | Avoids docblocks under the no-comments rule |
| 2026-10-24 | Supported locales: `en` (default) and `tr` | Matches `docs/I18N.md` specification |
| 2026-10-24 | Root namespace `App\` and project name `app/framework` | Matches `agent.md` and `docs/ARCHITECTURE.md` |

---

## 14. Open Tasks

- [ ] Complete Phase 0 from `docs/ROADMAP.md`

---

## 15. Known Issues

None.

---

## 16. Assumptions Log

- Supported locales set to `en` (default) and `tr` as shown in `docs/I18N.md`.

---

## 17. Change Log

| Date | Summary | Files | Commit |
|---|---|---|---|
| 2026-10-24 | Initialize git, `.gitignore`, `.editorconfig`, root docs, and enrich `docs/ROADMAP.md` | `.gitignore`, `.editorconfig`, `MEMORY.md`, `README.md`, `CHANGELOG.md`, `docs/*`, `storage/*` | initial |
