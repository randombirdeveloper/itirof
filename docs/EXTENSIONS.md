# Extensions, Themes, and Hooks

Every feature of this framework is an **extension**. Every visual layer is a **theme**. The core only provides the machinery. This document specifies that machinery.

---

## 1. Concepts

| Concept | Meaning |
|---|---|
| Extension | A self-contained package adding routes, entities, services, middleware, permissions, translations, assets, and hook listeners |
| Theme | A package providing templates and assets; may extend a parent theme |
| Hook point | A named place in core or theme code where extensions may act or alter data |
| Action | A hook that triggers side effects or renders extra output |
| Filter | A hook that receives a value and returns a transformed value |
| Attach | Activate an extension so it integrates into hook points |
| Detach | Deactivate an extension without deleting its data |

Extensions never edit core or theme files. They only register against hook points and registries.

---

## 2. Directory Layout

```
extensions/
└── example/
    ├── extension.json
    ├── src/
    │   ├── Controllers/
    │   ├── Services/
    │   ├── Repositories/
    │   ├── Entities/
    │   ├── Listeners/
    │   └── ExampleProvider.php
    ├── database/migrations/
    ├── resources/{lang,views}/
    ├── assets/{src,dist}/
    └── tests/

themes/
└── default/
    ├── theme.json
    ├── views/
    └── assets/{src,dist}/
```

Extension code uses its own PSR-4 namespace, declared in the manifest, for example `Extensions\Example\`.

---

## 3. Extension Manifest

`extension.json` (no comments allowed):

```json
{
    "name": "vendor/example",
    "version": "1.0.0",
    "description_key": "ext.example.title",
    "type": "extension",
    "namespace": "Extensions\\Example",
    "provider": "Extensions\\Example\\ExampleProvider",
    "requires": {"php": "^8.4", "core": "^1.0"},
    "dependencies": {},
    "permissions": ["example.view", "example.manage"],
    "hooks": {
        "actions": {"header.after": ["Extensions\\Example\\Listeners\\HeaderBadge"]},
        "filters": {}
    },
    "migrations": "database/migrations",
    "routes": "src/routes.php",
    "middleware": [],
    "assets": {"css": ["assets/dist/example.css"], "js": ["assets/dist/example.js"]},
    "components": [],
    "translations": "resources/lang",
    "views": "resources/views",
    "integrity": {"algorithm": "sha256", "hash": "<package hash>", "signature": "<detached signature>"}
}
```

Validation rejects unknown keys, invalid versions, namespaces outside the extension, and any path that escapes the extension directory. `ExtensionRegistrar` dynamically registers each extension's PSR-4 namespace, manifest `components`, and manifest `assets` on `attach`, and removes its components, assets, hooks, and translations on `detach`.

---

## 4. Lifecycle

States live in `ExtensionStatus`: `AVAILABLE`, `INSTALLED`, `ATTACHED`, `DETACHED`, `FAILED`.

| Operation | Effect |
|---|---|
| `install` | Verify integrity and signature, validate manifest, check core version and dependencies, run migrations, register permissions, set `INSTALLED` |
| `attach` | Register provider, routes, middleware, hook listeners, translations, views, assets; set `ATTACHED` |
| `detach` | Remove all registrations; keep data and permissions; set `DETACHED` |
| `uninstall` | Detach first, run migrations down, remove permissions, role bridges, settings, and cache; set `AVAILABLE` |
| `update` | Verify the new package, run new migrations, keep state; roll back on failure |

Rules:

- Each operation is transactional where possible and fully reversible.
- Failures set `FAILED`, log the cause, and leave the system in its previous working state.
- Dependencies are resolved before `attach`; an extension cannot be detached or uninstalled while another attached extension requires it.
- Lifecycle actions require specific permissions and are audit-logged.

CLI examples:

```bash
bin/console extension:install example
bin/console extension:attach example
bin/console extension:detach example
bin/console extension:uninstall example
bin/console extension:update example
bin/console extension:list
```

---

## 5. Hook System

### 5.1 Names

All hook names are cases of `HookName`. Naming scheme: `AREA_POINT`, for example `HEADER_AFTER`, `FOOTER_BEFORE`, `USER_LOADED`, `ROUTE_REGISTERED`.

### 5.2 API

```php
$this->hooks->action(HookName::USER_REGISTERED, $user);

$title = $this->hooks->filter(HookName::PAGE_TITLE, $title);
```

Listener contracts:

```php
interface ActionListener
{
    public function handle(HookContext $context): void;
}

interface FilterListener
{
    public function handle(mixed $value, HookContext $context): mixed;
}
```

Rules:

- Listeners run in ascending priority; equal priorities keep registration order.
- A throwing listener is caught, logged, and skipped; it never breaks the page.
- Filters must return the same type they received unless the hook contract states otherwise.
- Hooks fired from Services provide DTO or entity data, never raw request objects.

### 5.3 Template Hook Points

Themes define hook points in Twig. Output is collected from attached extensions with no theme change required:

```twig
<header>
    {{ hook(hooks.headerBefore) }}
    <nav>{{ nav }}</nav>
    {{ hook(hooks.headerAfter) }}
</header>
```

Extension output is treated as untrusted: it is sanitized or rendered through an extension Twig template that autoescapes. Raw HTML output requires an explicit `Sanitizer` pass.

### 5.4 Standard Hook Points

Core themes MUST expose at least: `head.end`, `body.start`, `header.before`, `header.after`, `main.before`, `main.after`, `sidebar.before`, `sidebar.after`, `footer.before`, `footer.after`, `body.end`. Each is a case in `HookName`.

---

## 6. Themes

`theme.json`:

```json
{
    "name": "vendor/default-theme",
    "version": "1.0.0",
    "type": "theme",
    "parent": null,
    "views": "views",
    "assets": {"css": ["assets/dist/theme.css"], "js": ["assets/dist/theme.js"]},
    "translations": "resources/lang",
    "hooks_provided": [
        "head.end", "body.start", "header.before", "header.after",
        "main.before", "main.after", "sidebar.before", "sidebar.after",
        "footer.before", "footer.after", "body.end"
    ]
}
```

Rules:

- Template lookup order: active theme, parent theme, extension views, core views.
- Themes contain presentation only; no business logic and no queries.
- A theme must declare the hook points it renders so the manager can warn about unbound extensions.
- Switching themes never changes data and keeps attached extensions working.

---

## 7. Extension Code Rules

Extensions follow every rule in `agent.md`:

- Layers: Controller, Service, Repository, Entity, DTO, Mapper.
- ORM only, no raw SQL, migrations through the schema builder.
- Enums for statuses, permissions, hook names, and route names.
- i18n for all text, with translation files inside the extension.
- Tests in the extension's `tests/` directory.
- No comments, `strict_types`, 300-line limit.

Extensions may read the core through contracts only, never through internal classes.

---

## 8. Registration Surfaces

| Surface | Extension provides | Cleanup on detach |
|---|---|---|
| Routes | Route definitions with localized slug keys | Removed |
| Middleware | Classes with `#[MiddlewareMeta]` | Removed from pipeline |
| Permissions | Keys declared in manifest | Kept until uninstall |
| Translations | Namespaced language files | Unloaded |
| Views | Namespaced Twig directory | Unregistered |
| Assets | Entries for the Asset Loader | Dropped |
| Hooks | Listener classes | Unbound |
| Migrations | Schema changes | Reverted on uninstall |
| CLI | Commands | Unregistered |

---

## 9. Security Rules for Extensions

- Verify package integrity and signature before install.
- Extensions run in the same PHP process, so installation is restricted to privileged users with explicit permission and audit logging.
- An extension cannot register routes or permissions in the core namespace.
- Hook output is escaped or sanitized.
- Extensions must not write outside their storage subdirectory.
- Failing extensions are isolated and flagged `FAILED`.

---

## 10. Authoring Checklist

- [ ] `extension.json` valid, versions and dependencies set
- [ ] Provider registers services only through contracts
- [ ] All text in translation files for every supported locale
- [ ] Permissions declared and enforced
- [ ] Migrations reversible
- [ ] Hooks documented in `MEMORY.md`
- [ ] Attach and detach leave no residue (tested)
- [ ] Security checklist applied
- [ ] Tests pass, no comments, files under 300 lines

---

## 11. Theme Component Contract

Themes declare the visual components a page builder may place. Builders never hardcode component names.

```json
{
    "components": [
        {
            "name": "hero",
            "label": "theme.component.hero",
            "view": "components/hero.twig",
            "accepts": ["button"],
            "props": [
                {"name": "title", "type": "text", "label": "theme.prop.title", "required": true},
                {"name": "align", "type": "enum", "label": "theme.prop.align", "options": ["start", "center"], "default": "start"}
            ]
        }
    ]
}
```

Rules:

- Component names are unique per theme; `view` resolves through the template lookup order of §6 and must not escape the theme directory.
- `accepts` lists child component names; omitted means a leaf; `"*"` accepts any component.
- Prop `type` values come from a `PropType` enum: `string`, `text`, `int`, `bool`, `enum`, `url`, `choice`. `choice` takes its options from a `PropOptionsSourceInterface` named by the prop `source`. A prop may set `translatable` to hold per-locale values. Labels are i18n keys present in every locale.
- `ManifestValidator` rejects unknown component keys, duplicate names, unknown prop types, and unresolved views.
- `ThemeComponentRegistry` is a core contract exposing the active theme's components plus those registered by attached extensions. It is rebuilt on theme switch and cached under a `CacheKey`.
- An extension registers components only through the registry in provider `boot` and removes them on detach. Theme components win over extension components of the same name. The Menu extension registers `menu`.
- Pagebuilder provides only `container`, `row`, `column`, `section`. Every other component comes from a theme or a registering extension.
- A layout node whose component is absent from the registry is kept, flagged missing, skipped at render, and logged.
- Uninstalling `vendor/pagebuilder` or `vendor/menu` executes each extension's migration `down()`, dropping `pb_layout_versions`/`pb_layouts` and `menu_item_translations`/`menu_items`/`menus`.
