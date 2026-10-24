# Menu and Pagebuilder — Implementation Plan

Binding plan for `extensions/menu` and `extensions/pagebuilder` (phases 13–19 of `docs/ROADMAP.md`). Rules: `agent.md` §21.1. Core stays domain-agnostic; all domain logic lives in extensions.

---

## 1. Findings That Shape the Plan

Verified against the code on 2026-10-24 (code wins over older docs).

| # | Finding | Consequence |
|---|---|---|
| F1 | `ExtensionManager::attach` runs only from the CLI. No HTTP request re-registers `ATTACHED` extensions (hooks, views, translations, provider are in-memory only). | Phase 13 adds a runtime bootstrap. Without it no extension works on the web. |
| F2 | `ThemeManager::activate` is never called at runtime; `TwigRenderer` adds only the active theme's own views dir from config (no parent chain, no theme translations). | Phase 13 wires activation from `view.active_theme`. |
| F3 | `ExtensionManager.php` is 293 of 300 allowed lines. | Registration logic is extracted into `ExtensionRegistrar` before any change. |
| F4 | `dependencies` only checks the dependency is installed; nothing blocks detaching a required extension. | `ExtensionDependencyGuard` (attached check, dependents check). |
| F5 | `RouteDefinition` accepts string names, string slug keys, a `permission`, and an `extensionNamespace`; `Router::removeByExtension` exists. Provider `boot` receives the container. | Extensions register routes in `boot`; no core route loader needed. |
| F6 | Twig `hook(name, payload)` accepts any string; hook output is concatenated raw into `Markup`. | Slots use `hook('layout.slot', ...)`; listeners MUST return only Twig-rendered output. |
| F7 | `TableBlueprint` has `text` but no long text or JSON column. | Core gains `longText()`; trees are stored as JSON text. |
| F8 | `AuthorizerInterface::can` accepts `PermissionKey\|string`; `Table` attribute accepts `string`; `CsrfGuard` accepts `_csrf` field or `X-CSRF-Token` header. | Extension-owned enums supply values; JS posts with the header. |
| F9 | `loader.js` mounts `./modules/<name>.js` for `[data-module]`; extension assets are listed in the manifest. | Phase 18 verifies how extension modules are published before writing the DnD module. |
| F10 | Architecture test scans `extensions/` and `assets/` for comments and 300 lines. | A vendored SortableJS needs a documented exclusion (Phase 18). |

---

## 2. Resolved Contradictions

| # | Conflict | Decision |
|---|---|---|
| C1 | SortableJS "if needed" vs hand-written native drag | SortableJS is used, vendored and pinned. Native drag is not hand-written. |
| C2 | One layout per locale vs per-locale content | One shared tree per slot; `translatable` props hold per-locale values with default fallback. |
| C3 | `page.layout` filter plus a `pagebuilder` Twig function | The core has no Twig function API for extensions; use the existing `hook('layout.slot', {slot})`. |
| C4 | Ownership checks vs one shared layout | No per-user layouts; permission gating plus audit log. |
| C5 | Components only from themes vs Menu component | Registry sources: theme first, then extensions. Menu registers `menu` in provider `boot`. Pagebuilder registers the four primitives. A theme may override a primitive by declaring the same name. |
| C6 | Pagebuilder "requires" Menu | Manifest key is `dependencies`, enforced by the guard (F4). |
| C7 | `docs/EXTENSIONS.md` §3/§6 manifests differ from the validator | Code wins; Phase 13 syncs those sections. |
| C8 | `PropType` values `menu`, `image` | Generic `choice` with an options source replaces `menu`; `image` is dropped (use `url`). |
| C9 | Permission enum in `agent.md` vs core `PermissionKey` | Extensions own `Extensions\X\Enums\*` backed enums; the core enum is untouched. |
| C10 | Docs say `routes` manifest key registers routes | Provider `boot` registers routes; the `routes` key stays unused. |
| C11 | Roadmap Phase 13 started with the contract | Runtime bootstrap is now Phase 13; the contract is Phase 14. |

---

## 3. Architecture

```
theme.json components ─┐
Menu provider boot ────┼─▶ ThemeComponentRegistry ─▶ Builder palette + NodeTreeValidator
Pagebuilder primitives ┘                                   │
                                                           ▼
Admin forms/JS ─▶ Controller ─▶ LayoutEditorService ─▶ LayoutService ─▶ Repository ─▶ pb_layouts, pb_layout_versions
                                                           │
Theme template: {{ hook('layout.slot', {slot:'home.main'}) }} ─▶ LayoutSlotListener ─▶ LayoutRenderer ─▶ component Twig views
```

Rules:

- Registry precedence: active theme chain (child over parent) > extensions. Collisions log a warning.
- A node tree is `{id, type, props, children}`. `id` matches `n_[a-f0-9]{12}`. Props map `name` to a scalar, or for `translatable` props to `{locale: scalar}`.
- Rendering is children-first: each node renders its component view with `props` (locale-resolved) and `children` (a Twig `Markup` produced by a prior Twig render). Missing components are skipped and logged once per request.
- Theme templates own slot placement. A slot with no published layout renders nothing.

---

## 4. Data Model (Pagebuilder)

| Table (enum `PagebuilderTable`) | Columns (enum `PagebuilderColumn`) | Notes |
|---|---|---|
| `pb_layouts` | `id`, `slot` (unique, `[a-z0-9._-]{1,64}`), `draft_tree` (longText JSON), `published_version_id` (nullable int), `version` (optimistic lock), timestamps, soft delete | One row per slot |
| `pb_layout_versions` | `id`, `layout_id`, `version_no`, `tree` (longText JSON), `created_by` (int), `note` (string), `created_at` | Immutable; rollback copies into the draft |

Relations: layout `hasMany` versions. Reads for render use two queries at most (layout by slot, version by pointer) and are cached.

Menu tables (`MenuTable`): `menus` (`id`, `slug` unique, timestamps, soft delete), `menu_items` (`id`, `menu_id`, `parent_id` nullable, `position`, `target_type` enum `route|path|external`, `target_value`, timestamps, soft delete), `menu_item_translations` (`id`, `item_id`, `locale`, `label`; unique `item_id`+`locale`). A menu renders with three queries (menu, all items, all translations) and is assembled in memory (no N+1).

---

## 5. Core Additions (all generic)

| Addition | Purpose |
|---|---|
| `ExtensionRegistrar`, `ExtensionRuntime` | Shared registration; boot `ATTACHED` extensions per request in dependency order; failures are isolated, logged, flagged `FAILED` |
| `ExtensionDependencyGuard` | Dependencies must be attached; detach and uninstall refused while dependents are attached |
| `ThemeManager::activeComponents`, `ThemeComponentRegistryInterface`, `ThemeComponentRegistry` | Component discovery and extension registration |
| `PropType`, `ComponentDefinition`, `PropDefinition`, `ComponentManifestValidator` | Typed component schema and manifest validation |
| `PropOptionsSourceInterface` | Extension-supplied options for `choice` props (container-tagged) |
| `HookName::LAYOUT_SLOT` (`layout.slot`), `SecurityEvent::EXTENSION_ACTION`, `CacheKey::COMPONENTS`, `TableBlueprint::longText()` | Small enum and schema additions |
| `LangKey` cases | Component and dependency error keys, `en` and `tr` |

`PropType`: `string`, `text`, `int`, `bool`, `enum`, `url`, `choice`. Prop fields: `name`, `type`, `label`, `required`, `default`, `options` (enum), `source` (choice), `translatable`, `max` (length or value).

---

## 6. Phases

Each step ends in its own commit with tests and a `MEMORY.md` update. No step starts before the previous step is green.

### Phase 13 — Runtime Bootstrap Foundation (core)

| Step | Work | Tests |
|---|---|---|
| 13.1 | Extract `ExtensionRegistrar` (autoloader, translations, views, middleware, manifest hooks, provider) from `ExtensionManager`; `attach` and `detach` delegate | Existing `ExtensionAndThemeLifecycleTest` stays green untouched |
| 13.2 | `ExtensionRuntime::bootAttached()` called from kernel boot (HTTP and console); no DB status writes | Feature: attach in DB, fresh container, request shows the example badge; failing provider is flagged `FAILED` and the page renders |
| 13.3 | Activate the theme chain at boot from `ConfigKey::VIEW_ACTIVE_THEME`; remove the duplicated single-dir logic in `TwigRenderer` | Feature: child theme overrides parent view; theme translations resolve |
| 13.4 | `ExtensionDependencyGuard` wired into `install`, `attach`, `detach`, `uninstall` through the registrar | Integration: dependent blocks detach; missing dependency blocks attach |
| 13.5 | Add `HookName::LAYOUT_SLOT`, `SecurityEvent::EXTENSION_ACTION`, `CacheKey::COMPONENTS`, `TableBlueprint::longText()`, `LangKey` cases (`en`, `tr`) | Unit: blueprint output; missing-key test stays green |
| 13.6 | Sync `docs/EXTENSIONS.md` §3, §6 with the real manifests; update `MEMORY.md` | Architecture test |

Done when: an extension attached via CLI works in a separate HTTP request and the old tests are untouched and green.

### Phase 14 — Theme Component Contract (core)

| Step | Work | Tests |
|---|---|---|
| 14.1 | `PropType`, definitions, `ComponentManifestValidator`: unknown keys, name regex and uniqueness, `accepts` targets exist or `"*"`, view file inside the theme views dir, prop types, non-empty enum options, defaults match type, label keys exist in all locales; add `components` to theme keys | Unit: one case per rejection |
| 14.2 | `ThemeManager::activeComponents()` merges the parent chain (child wins) | Integration: parent and child themes |
| 14.3 | `ThemeComponentRegistry`: `all`, `find`, `registerExtension(namespace, definition)`, `removeByExtension`; cache under `CacheKey::COMPONENTS` keyed by theme slug and manifest hash | Unit: precedence, collision warning, rebuild after theme switch |
| 14.4 | `PropOptionsSourceInterface` and tagged lookup | Unit |
| 14.5 | `themes/default`: components `heading`, `text`, `button`, `card` with views under `views/components/` and i18n labels | Integration: registry lists them |
| 14.6 | Fixture themes `tests/Fixtures/themes/{alpha,beta}` | Feature: palette differs after switching themes; no pagebuilder code in the core |

Done when: switching between two fake themes changes the registry output, and `ExtensionRuntime` unloads registry entries on detach.

### Phase 15 — Menu Extension

| Step | Work | Tests |
|---|---|---|
| 15.1 | Skeleton: `extension.json` (`dependencies` empty, permissions `menu.view`, `menu.manage`), provider, enums (`MenuTable`, `MenuColumn`, `MenuPermission`, `MenuRoute`, `MenuLang`), migration, `en` and `tr` lang | Integration: migration up and down; attach and detach leave no residue |
| 15.2 | Entities and repositories (`Menu`, `MenuItem`, `MenuItemTranslation`) | Integration: eager load query count |
| 15.3 | `MenuTreeService`: create, rename, move (reparent and reorder, cycle prevention, depth limit 5, transactional), delete subtree | Unit: cycles, depth, ordering; Integration: transactions |
| 15.4 | Target validation: `route` must exist in the router, `path` internal only (`RedirectGuard`), `external` https only with `rel="noopener noreferrer"` | Unit incl. `javascript:` and protocol-relative payloads |
| 15.5 | `MenuRenderer` view model and `menu` component (props `menu` choice, `orientation` enum); `MenuOptionsSource` | Feature: renders localized labels; escape test |
| 15.6 | Admin forms: list, edit items, move up, down, in, out (POST + CSRF, permission per route, audit `EXTENSION_ACTION`) | Feature: 403 without permission, CSRF rejection, IDOR-free default deny |

Done when: a menu is built in the admin, rendered through the `menu` component, reordered by form controls, and detach removes routes, hooks, and the component.

### Phase 16 — Pagebuilder Backend

| Step | Work | Tests |
|---|---|---|
| 16.1 | Skeleton and migrations (`pb_layouts`, `pb_layout_versions`), enums, `dependencies: {"vendor/menu": ...}`, permissions `pagebuilder.view/edit/publish` | Integration: up, down, attach, detach |
| 16.2 | Primitives `container`, `row`, `column`, `section` registered in provider `boot`; props are enums only (`width`, `gap`, `span`, `tag`), CSS classes come from a whitelist map, never from user text | Unit |
| 16.3 | `NodeTreeValidator`: id format and uniqueness, type exists, props known, scalar coercion per `PropType`, `accepts`, limits (depth 8, 300 nodes, 512 KB), locale keys valid, `url` rejects `javascript:` and `data:` | Unit: table of malicious and boundary trees |
| 16.4 | `NodeTreeMover` (pure): move node to parent and index, cycle prevention, `accepts` check, insert, delete, duplicate | Unit |
| 16.5 | `LayoutService`: save draft (optimistic lock conflict error), publish (version row plus pointer in one transaction), rollback (copy version into draft), audit on each | Integration: concurrent save; rollback restores |
| 16.6 | `LayoutRenderer` and `LayoutSlotListener` on `layout.slot`; render cache keyed by slot, version id, locale, theme signature; recursion guard; missing components skipped and logged | Feature: XSS payload escaped; missing component skipped; theme switch re-renders |
| 16.7 | `MissingComponentReporter` (flags nodes absent from the registry) | Unit |

Done when: a published tree renders in two themes, unknown components or props are rejected on save, and no query exceeds the budget in §8.

### Phase 17 — Form Builder (no JavaScript required)

| Step | Work | Tests |
|---|---|---|
| 17.1 | Routes (group `WEB`, `permission` set per route): layouts list, create slot, editor, add node, update props, move node, delete node, save draft, publish, rollback, versions, preview | Feature: 403 matrix |
| 17.2 | DTOs (reject unknown fields) and `LayoutEditorService`; controllers stay thin | Unit and feature |
| 17.3 | Twig prop-form partial per `PropType`, generated from `PropDefinition`; locale tabs for `translatable`; palette from the registry; missing-component banner | Feature: form for a fake theme component |
| 17.4 | Preview renders the draft tree through the same renderer; draft never leaks to public slots | Feature |
| 17.5 | `en` and `tr` keys for every builder string; parity test must pass | Existing i18n test |

Done when: an administrator assembles, reorders, saves, publishes, and rolls back a layout using forms only; unauthorized, CSRF-less, and stale-version requests are rejected.

### Phase 18 — Drag and Drop (SortableJS)

| Step | Work | Tests |
|---|---|---|
| 18.1 | Confirm how extension JS modules reach `public/assets/dist` and how `loader.js` finds them (F9); adapt the extension asset entry if needed | Feature: asset resolves with SRI |
| 18.2 | Vendor the current stable SortableJS 1.15.x, record version and sha384 in `MEMORY.md`, ship its MIT notice; add a documented exclusion for the vendor directory in the architecture test (F10) | Architecture test |
| 18.3 | `modules/LayoutDnd.js` ES module (`data-module`); all URLs, text, and selectors from `data-*`; CSRF through `X-CSRF-Token` read from the page meta; no `innerHTML` | JS-rule architecture test |
| 18.4 | Move posts `{node, parent, index}` to the same move endpoint and service as the forms; on rejection the UI restores the previous order | Feature: endpoint returns the JSON Response DTO and `409` on stale version |
| 18.5 | Keyboard moves (Alt + arrow keys), `aria-live` announcements from `data-*` text, visible focus, touch support from the library | Manual checklist recorded in `MEMORY.md` |

Done when: nested moves work by pointer, touch, and keyboard, and every move passes the server validator.

### Phase 19 — Hardening and Release

- Full `docs/SECURITY.md` pass: stored and reflected XSS through props, CSRF, mass assignment, default-deny, open redirect through `url` props and menu targets, template path traversal through component `view`, resource exhaustion (tree limits, recursion), race conditions (optimistic lock, transactions), SRI and CSP for the vendored script.
- Query budget review (§8), cache invalidation review, uninstall behavior documented (migrations down delete layouts and menus).
- `CHANGELOG.md` entry, `MEMORY.md` and docs synchronized with the code, version tag.

---

## 7. Security Matrix

| Threat | Control |
|---|---|
| Stored XSS in props | Twig autoescape, no `|raw`, prop type coercion, class names from enum whitelists |
| Malicious URLs | `url` type allows `https`, `http`, and internal paths only; menu `external` is `https` only |
| Privilege escalation | Permission per route, default deny, audit log of every write |
| CSRF | Existing `CsrfMiddleware`; JS uses `X-CSRF-Token` |
| Mass assignment | `#[Fillable]` and Request DTOs that reject unknown fields |
| Resource exhaustion | Depth, node, and byte limits on save; renderer recursion guard |
| Lost updates | Optimistic lock `version`; conflict returns `409` |
| Template traversal | Component `view` validated inside the theme views directory |
| Broken extension | Runtime isolates and flags `FAILED`; pages keep rendering |

---

## 8. Query and Size Budgets

| Path | Budget |
|---|---|
| Published slot render, cold | 2 queries |
| Published slot render, cached | 0 queries |
| Menu render, cold | 3 queries |
| Builder editor page | 4 queries plus the registry cache |
| Source file size | 300 lines max; split validators, mover, renderer, and services by responsibility |

---

## 9. i18n Key Groups

Extension namespaces `vendor/menu` and `vendor/pagebuilder`, files `ext.php` in `en` and `tr`, with groups `ext.<name>.ui`, `ext.<name>.error`, `ext.<name>.component`, `ext.<name>.route`. Theme component labels live in each theme's `resources/lang` under `theme.component.*` and `theme.prop.*`. Every key exists in all locales.

---

## 10. Test Matrix

| Level | Coverage |
|---|---|
| Unit | Component and prop validation, tree validator, tree mover, menu tree service, target validation |
| Integration | Runtime boot, dependency guard, migrations, repositories, layout transactions, attach and detach without residue |
| Feature | 403 and CSRF matrix, stale version, XSS payloads, theme switch palette and render, missing component handling |
| Architecture | Existing checks apply to both extensions; new checks only for the vendor exclusion and the no-`innerHTML` JS rule |

Before writing a test, check the `MEMORY.md` test inventory to avoid duplicates.

---

## 11. Risks

| Risk | Mitigation |
|---|---|
| Runtime bootstrap changes the request path for every extension | Phase 13 keeps old tests unchanged and adds a feature test for the new path |
| Vendored library versus the no-comments rule | Explicit, tested exclusion limited to one directory |
| Component labels and namespaces for themes | Phase 14.1 verifies label resolution through `Translator::registerNamespace` before the default theme is extended |
| Registry cache staleness | Key includes theme slug and manifest hash |
| Scope growth | Rich text, media pickers, and per-user layouts are out of scope |
