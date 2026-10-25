# Community & Moderation Extensions Specification (`v1.7.0`)

This document is the binding implementation plan for the four community and moderation extensions (`extensions/wordfilter`, `extensions/aimoderation`, `extensions/report`, `extensions/ship`) and their domain-agnostic core enablers. Every rule in `agent.md` applies without exception.

---

## 1. Core Enablers (`app/` — Domain-Free)

The core remains strictly isolated (`agent.md` §1, §21). Only generic, domain-free primitives enter `app/`:

- `App\Enums\ScreeningDecision` (`allowed`, `flagged`, `rejected`, with `label(): string`).
- `App\DTO\ContentScreeningSubject` (`final readonly`): `context` (`string`), `fields` (`array<string, string>`), `locale` (`Locale`), `actorId` (`?int`).
- `App\DTO\ContentScreeningResult` (`final readonly`): `decision` (`ScreeningDecision`), `field` (`?string`), `langKey` (`?string`), `source` (`?string`), `params` (`array<string, string>`), `translationNamespace` (`?string`).
- `App\Contracts\ContentScreenerInterface` & `App\Services\ContentScreener`: dispatches `HookName::CONTENT_SCREEN` (`content.screen`) filter hook. Because `HookDispatcher::filter()` isolates listener exceptions, screening extensions return a `ContentScreeningResult` value object instead of throwing inside the hook. If `decision === ScreeningDecision::REJECTED`, `ContentScreener::screen()` throws a `ValidationException` with the localized message so it bubbles up to the global error handler (`agent.md` §18). When no screening extension is attached, `screen()` returns `allowed()`.
- `App\Contracts\HttpClientInterface::postJson(string $url, array $payload, array $headers = [], int $timeoutSeconds = 5): array`: outbound JSON `POST` on `App\Support\HttpClient` enforcing SSRF/DNS rebinding protection (`validateTargetUrl`), response size caps, and secret header masking.

---

## 2. Confession Extension Integration (`extensions/confession`)

- `ConfessionService::create()` and `CommentService::create()` call `ContentScreenerInterface::screen()` before persisting.
- If the returned result is `ScreeningDecision::FLAGGED`, the confession or comment is persisted with `PENDING` status (`published_at = null`) for moderator review.
- New template hook points in `extensions/confession/resources/views/` (`ConfessionHook` enum):
  - `confession.card.actions` (`partials/confession-card.twig`)
  - `confession.detail.actions` (`components/confession-detail-card.twig`)
  - `comment.item.actions` (`components/confession-comments.twig`)
- Report target bridge listener (`ConfessionReportTargetListener`) listening on `report.target.resolve` and `report.target.moderate` filter hooks so `extensions/report` remains decoupled from `extensions/confession`.

---

## 3. Banned Word Filter Extension (`extensions/wordfilter` — `vendor/wordfilter`)

- **Namespace:** `Extensions\Wordfilter`
- **Tables (`WordfilterTable`):** `wf_terms` (`WordfilterTerm`), `wf_settings` (`WordfilterSetting`), `wf_hits` (`WordfilterHit`).
- **Normalization (`TermNormalizer`):** Turkish lowercase (`İ->i`, `I->ı`), ASCII folding (`ç->c`, `ğ->g`, `ı->i`, `ö->o`, `ş->s`, `ü->u`), zero-width character removal, basic leet mapping (`0->o`, `1->i`, `3->e`, `4->a`, `5->s`, `@->a`, `$->s`), repeated-character collapsing, single-letter separator stripping.
- **Match modes (`WordfilterMatchMode`):** `word` (token boundary, default), `contains` (substring). No user-supplied regex (prevents ReDoS).
- **Hook:** `HookName::CONTENT_SCREEN` filter at priority `10` (runs before AI moderation). Matching content returns `ContentScreeningResult::rejected()` and records a hashed hit in `wf_hits` (never raw user text).
- **Admin (`WordfilterRoute::ADMIN_*`, `isAdmin: true`, `pageName: WordfilterRoute::ADMIN_INDEX`):** term list, create/bulk-import, toggle/delete, settings (`reveal_term`), 7-day hit counter. Permissions: `wordfilter.view`, `wordfilter.manage`.

---

## 4. Multi-Provider AI Moderation Extension (`extensions/aimoderation` — `vendor/aimoderation`)

- **Namespace:** `Extensions\Aimoderation`
- **Providers (`AiProvider` enum, fixed HTTPS endpoints — no user-supplied URLs):**
  1. `deepseek` (`https://api.deepseek.com/v1/chat/completions`)
  2. `openai` (`https://api.openai.com/v1/chat/completions`)
  3. `xai` (`https://api.x.ai/v1/chat/completions`)
  4. `mistral` (`https://api.mistral.ai/v1/chat/completions`)
  5. `anthropic` (`https://api.anthropic.com/v1/messages`)
  6. `gemini` (`https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent`)
- **Secrets (`agent.md` §19):** API keys are read strictly from environment / Docker secrets (`AI_MODERATION_{DEEPSEEK,OPENAI,XAI,MISTRAL,ANTHROPIC,GEMINI}_API_KEY`). Keys are never stored in the database, rendered in HTML, or written to logs. The admin panel displays only configured/missing status badges.
- **Tables (`AimoderationTable`):** `am_settings` (`AimoderationSetting`), `am_verdicts` (`AimoderationVerdict`), `am_usage` (`AimoderationUsage`).
- **Hook:** `HookName::CONTENT_SCREEN` filter at priority `50`. Skips if already `REJECTED`. Checks `am_verdicts` by `content_hash` before calling outbound HTTP. Scores categories (`sexual`, `sexual_minors`, `harassment`, `hate`, `violence`, `self_harm`, `personal_data`) 0–100. `sexual_minors` has a fixed non-overridable strict ceiling (`20`). Scores `>= reject_threshold` return `REJECTED`; scores `>= review_threshold` return `FLAGGED` (`PENDING` queue). On API timeout/invalid JSON/daily cap reached, applies `AimoderationFailurePolicy` (`pending`, `allow`, `reject`).
- **Admin (`AimoderationRoute::ADMIN_*`, `isAdmin: true`):** provider/model/threshold/failure-policy/daily-cap settings, key readiness badges, recent verdict log, connection test action. Permissions: `aimoderation.view`, `aimoderation.settings`.

---

## 5. Content Reporting Extension (`extensions/report` — `vendor/report`)

- **Namespace:** `Extensions\Report`
- **Tables (`ReportTable`):** `rp_categories` (`ReportCategory`), `rp_category_translations` (`ReportCategoryTranslation`), `rp_cases` (`ReportCase`), `rp_reports` (`ReportEntry`), `rp_settings` (`ReportSetting`).
- **Decoupled Target Resolution:** dispatches `report.target.resolve` and `report.target.moderate` filter hooks so any attached content extension (`confession`, `ship`) can expose reportable targets and moderation actions without cross-extension imports.
- **Public UI:** renders report trigger buttons on `confession.card.actions`, `confession.detail.actions`, `comment.item.actions`, and `ship.card.actions` hooks plus a modal dialog (`ReportDialog.js`, zero `innerHTML`, `ui_select` category, `ui_textarea` details, `ui_button` submit). Duplicate reports from the same `reporter_hash` per case are blocked; rate-limited via `RateLimiter`. When distinct reports on a case reach `auto_hide_threshold`, triggers `report.target.moderate` (`pending`).
- **Admin (`ReportRoute::ADMIN_*`, `isAdmin: true`):** case queue ordered by severity & report count, case resolution actions (`remove_target`, `hold_target`, `dismiss`, `resolve`), dynamic report category CRUD with `en`/`tr` translations, settings. Permissions: `report.view`, `report.moderate`, `report.settings`.

---

## 6. Curated Name Ship Extension (`extensions/ship` — `vendor/ship`)

- **Namespace:** `Extensions\Ship`
- **Privacy Rule:** Surnames and free-text names are forbidden. Users can only pair a curated popular male first name (`1,000` seeded names) with a curated popular female first name (`1,000` seeded names) by `id`.
- **Tables (`ShipTable`):** `sh_names` (`ShipName`), `sh_ships` (`ShipPair`), `sh_votes` (`ShipVote`), `sh_settings` (`ShipSetting`).
- **Public UI & Pagebuilder Components:** localized `/tr/shipler` and `/en/ships` page (`ShipRoute::INDEX`), `POST` create/vote actions, Pagebuilder components `ship-board` and `sidebar-ship-card` with `page_scope` visibility (`all`, `home`, `submit`, `detail`, `appeal`, `kvkk`), `ShipActions.js` ES module. Creating an already-existing `(male_name_id, female_name_id)` pair increments its vote for the caller (1 vote per `voter_hash` per pair).
- **Admin (`ShipRoute::ADMIN_*`, `isAdmin: true`):** curated name list management (add/toggle active), ship pair moderation (hide/publish/delete), settings. Permissions: `ship.view`, `ship.moderate`, `ship.settings`.
