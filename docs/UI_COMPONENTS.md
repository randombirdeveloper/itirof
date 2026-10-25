# Unified Custom UI Component Library — Architecture & Implementation Plan

Binding specification and phased implementation plan for the centralized, custom-styled, interactive UI Component Library (`resources/views/components/form/*` + `themes/default/assets/dist/css/ui-controls.css` + `themes/default/assets/dist/modules/{UiSelect,UiInput,UiTextarea}.js`) across `themes/default`, `themes/admin-default`, `themes/admin-ocean`, and all extensions (`confession`, `menu`, `pagebuilder`, `auth`). Governing rules: `agent.md` §12, §13, §14, §21.2, §22, §24.

---

## 1. Non-Negotiable Principles

1. **Single Source of Truth (`resources/views/components/form/*`):**
   - Every form and interactive control across all public themes, admin themes, and extensions MUST be rendered exclusively through `TwigRenderer` helpers (`ui_input`, `ui_select`, `ui_textarea`, `ui_checkbox`, `ui_button`) backed by `resources/views/components/form/{input,select,textarea,checkbox,button}.twig`.
   - Raw `<input>`, `<select>`, `<textarea>`, and `<input type="checkbox">` tags outside `resources/views/components/form/` are forbidden and blocked by `CodebaseArchitectureTest`.
   - Ad-hoc CSS rules targeting bare `input`, `select`, or `textarea` tags inside extension or theme stylesheets (`composer-legal.css`, `legal-appeal.css`, `detail-comments.css`, etc.) are forbidden; all visual styling lives in `themes/default/assets/dist/css/ui-controls.css` and is inherited by `themes/admin-default` and `themes/admin-ocean`.

2. **Zero Classic / Native OS Controls:**
   - **No classic native `<select>` dropdowns:** `ui_select` renders a custom interactive combobox shell (`.ui-select-shell`, `data-module="UiSelect"`) with a custom trigger button (`.ui-select-trigger`), Font Awesome chevron (`fa-solid fa-chevron-down`), floating surface popover (`.ui-select-popover`), live search filter input (when `searchable` or `> 5` options), custom option items (`.ui-select-option`, `role="option"`), and Font Awesome active checkmark (`fa-solid fa-check`), while keeping a synchronized visually-hidden `<select class="ui-select-native">` for zero-friction HTML form submission, `FormData`, and progressive enhancement.
   - **No classic bare `<input>` boxes:** Visible `ui_input` controls render inside a custom `.ui-input-shell` (`data-module="UiInput"`) with automatic or explicit contextual Font Awesome leading icons, custom focus glow rings, stripped browser spin buttons, and interactive trailing actions:
     - `type="password"`: show/hide password toggle button (`fa-regular fa-eye` / `fa-regular fa-eye-slash`)
     - `type="search"` (or `clearable: true`): one-click clear button (`fa-solid fa-xmark`)
     - `type="number"`: custom `-` / `+` stepper buttons (`fa-solid fa-minus` / `fa-solid fa-plus`) respecting `min`, `max`, and `step`
   - **No classic bare `<textarea>` boxes:** `ui_textarea` renders inside `.ui-textarea-shell` (`data-module="UiTextarea"`) with auto-grow height adjustment and an integrated footer bar displaying a live character counter pill (`0 / maxlength`).
   - **No classic browser checkboxes:** `ui_checkbox` renders inside `.ui-check-shell` with a visually-hidden `<input type="checkbox" class="ui-check-native">` and either a custom animated `.ui-check-box` (with Font Awesome `fa-solid fa-check`) or a smooth toggle switch track (`.ui-switch-track` + `.ui-switch-thumb` when `variant: 'switch'`).

3. **100% Design Token & Multi-Theme Parity:**
   - All UI components consume `--color-surface`, `--color-surface-elevated`, `--color-bg-sunken`, `--color-border`, `--color-border-strong`, `--color-primary`, `--color-primary-soft`, `--color-primary-text`, `--color-text`, `--color-text-secondary`, `--radius-sm`, `--radius-md`, and `--shadow-lg` from `themes/default/assets/dist/css/tokens.css`.
   - Every control adapts automatically to all 4 surface modes (`light`, `dark`, `midnight`, `ocean`) and all 5 accent palettes (`crimson`, `blue`, `emerald`, `cyan`, `amber`) in both the public site and the Admin Panel.

4. **Strict Security, CSP, Accessibility & `dataset` Isolation:**
   - Zero inline `style` attributes, zero `innerHTML`, zero comments (`//`, `/* */`, `{# #}`, `<!-- -->`), and zero hardcoded strings or selectors in JS.
   - All JS interaction is driven by `data-ui-*` attributes via `element.dataset` and mounted automatically by `assets/dist/loader.js`.
   - Full WAI-ARIA keyboard & screen-reader support (`role="combobox"`, `role="listbox"`, `role="option"`, `aria-expanded`, `aria-selected`, `ArrowDown`/`ArrowUp`/`Enter`/`Escape`/`Tab`).

---

## 2. Component Architecture & Markup Contracts

### 2.1 Custom Select (`resources/views/components/form/select.twig` — `ui_select`)

| Prop | Type | Default | Description |
|---|---|---|---|
| `name` | `string` | required | Form field name submitted with the form |
| `id` | `?string` | `null` | Element ID linked to `<label for="...">` |
| `options` | `iterable` | `[]` | Map (`value => label`) or list of `{value/id, label/name}` objects |
| `selected` | `mixed` | `null` | Currently selected option value |
| `use_scalar_options` | `bool` | `false` | When `true`, scalar list items use the same string for value and label |
| `icon` | `?string` | `null` | Optional leading Font Awesome class (`fa-solid fa-folder`, etc.) |
| `placeholder` | `?string` | `null` | Optional placeholder label when no option matches |
| `searchable` | `bool` | auto (`> 5`) | Enables live filter input inside the popover |
| `size` | `string` | `'md'` | `'sm'`, `'md'`, or `'lg'` |
| `required` | `bool` | `false` | Marks the underlying `<select>` required |
| `aria_label` | `?string` | `null` | Accessible label for the combobox trigger |
| `data` | `array` | `[]` | Extra `data-*` attributes applied to the native select |

**DOM Structure:**
- `.ui-select-shell[data-module="UiSelect"][data-ui-select]`
  - `select.ui-select.ui-select-native[data-ui-select-native]` (visually hidden, `tabindex="-1"`, `aria-hidden="true"`, holds all `<option>` nodes)
  - `button.ui-select-trigger[type="button"][data-ui-select-trigger][role="combobox"][aria-expanded="false"]`
    - Optional `<span class="ui-select-icon"><i class="..."></i></span>`
    - `<span class="ui-select-label" data-ui-select-label>{{ selected_label }}</span>`
    - `<span class="ui-select-chevron"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span>`
  - `div.ui-select-popover[data-ui-select-popover][hidden]`
    - Optional `div.ui-select-search` (`<i class="fa-solid fa-magnifying-glass"></i>` + `<input type="text" class="ui-select-search-input" data-ui-select-search>`)
    - `div.ui-select-listbox[role="listbox"][data-ui-select-list]`
      - `button.ui-select-option[type="button"][role="option"][data-ui-select-option][data-value="..."][data-label="..."][aria-selected="true|false"]`
        - `<span class="ui-select-option-text">{{ opt_label }}</span>`
        - `<i class="fa-solid fa-check ui-select-option-check" aria-hidden="true"></i>`

### 2.2 Custom Input (`resources/views/components/form/input.twig` — `ui_input`)

| Prop | Type | Default | Description |
|---|---|---|---|
| `type` | `string` | `'text'` | `'hidden'`, `'text'`, `'email'`, `'password'`, `'search'`, `'number'`, `'url'`, `'tel'` |
| `name` | `string` | required | Form field name |
| `id` | `?string` | `null` | Input ID |
| `value` | `mixed` | `null` | Initial value |
| `placeholder` | `?string` | `null` | Placeholder text |
| `icon` | `?string` | auto by `type` | Leading Font Awesome icon class (`false` to omit) |
| `size` | `string` | `'md'` | `'sm'`, `'md'`, or `'lg'` |
| `min` / `max` / `step` | `int\|string` | `null` | Numeric bounds for `type="number"` stepper |
| `minlength` / `maxlength` | `?int` | `null` | Text length constraints |
| `required` | `bool` | `false` | Required state |
| `data` | `array` | `[]` | Extra `data-*` attributes |

**DOM Structure (when `type != 'hidden'`):**
- `.ui-input-shell[data-module="UiInput"][data-ui-input-type="{{ field_type }}"]`
  - `<span class="ui-input-icon" aria-hidden="true"><i class="{{ resolved_icon }}"></i></span>`
  - `<input class="ui-input ui-input-control" data-ui-input-el ...>`
  - Trailing action slot (`.ui-input-actions`):
    - `type == 'password'`: `<button type="button" class="ui-input-action" data-ui-password-toggle><i class="fa-regular fa-eye" data-ui-eye-icon aria-hidden="true"></i></button>`
    - `type == 'search'`: `<button type="button" class="ui-input-action" data-ui-input-clear hidden><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>`
    - `type == 'number'`: `<button type="button" class="ui-input-step" data-ui-step="-1"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>` + `<button type="button" class="ui-input-step" data-ui-step="1"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>`

### 2.3 Custom Textarea (`resources/views/components/form/textarea.twig` — `ui_textarea`)

- `.ui-textarea-shell[data-module="UiTextarea"]`
  - `<textarea class="ui-textarea ui-textarea-control" data-ui-textarea-el ...>{{ value }}</textarea>`
  - `<div class="ui-textarea-bar">`
    - `<span class="ui-textarea-hint"><i class="fa-solid fa-align-left" aria-hidden="true"></i></span>`
    - `<span class="ui-textarea-counter" data-ui-textarea-counter>{{ value|length }}{% if maxlength is defined and maxlength %} / {{ maxlength }}{% endif %}</span>`

### 2.4 Custom Checkbox & Switch (`resources/views/components/form/checkbox.twig` — `ui_checkbox`)

- `<span class="ui-check-shell{% if variant|default('checkbox') == 'switch' %} ui-check-switch{% endif %}">`
  - `<input type="checkbox" class="ui-checkbox ui-check-native" ...>`
  - If `variant == 'switch'`: `<span class="ui-switch-track" aria-hidden="true"><span class="ui-switch-thumb"></span></span>`
  - Else: `<span class="ui-check-box" aria-hidden="true"><i class="fa-solid fa-check ui-check-icon"></i></span>`
  - Optional `<span class="ui-check-text">{{ label }}</span>`

### 2.5 Custom Button (`resources/views/components/form/button.twig` — `ui_button`)

- `<button type="{{ btn_type }}" class="btn ui-btn {{ btn_variant }} ..." ...>` with standardized Font Awesome icon slot (`icon`), `label` span, and size/variant modifiers (`btn-primary`, `btn-secondary`, `btn-ghost`, `btn-danger`, `btn-sm`, `btn-icon`).

---

## 3. Ordered Implementation Phases (`docs/ROADMAP.md` Phases 37–40)

- [x] **Phase 37 — Custom UI Component Templates (`resources/views/components/form/*`):**
  - [x] 37.1 Upgrade `select.twig` to render `.ui-select-shell` (`data-module="UiSelect"`), hidden `.ui-select-native`, custom `.ui-select-trigger`, floating `.ui-select-popover`, optional `.ui-select-search-input`, and `.ui-select-option` items with `fa-solid fa-check`.
  - [x] 37.2 Upgrade `input.twig` to render `.ui-input-shell` (`data-module="UiInput"`) with contextual Font Awesome leading icons and interactive password/search/number action buttons (keeping `type="hidden"` lightweight).
  - [x] 37.3 Upgrade `textarea.twig` to render `.ui-textarea-shell` (`data-module="UiTextarea"`) with live character counter bar and auto-resize support.
  - [x] 37.4 Upgrade `checkbox.twig` and `button.twig` to render `.ui-check-shell` (`.ui-check-box` with `fa-solid fa-check` and `.ui-switch-track` switch mode) and `.ui-btn`.

- [x] **Phase 38 — Unified UI Controls CSS & ES Modules (`themes/default` + Child Themes):**
  - [x] 38.1 Create `themes/default/assets/dist/css/ui-controls.css` (`<= 300` lines, zero comments) styling `.ui-input-shell`, `.ui-select-shell`, `.ui-select-popover`, `.ui-textarea-shell`, `.ui-check-shell`, `.ui-switch-track`, and `.ui-btn` across `light`, `dark`, `midnight`, and `ocean`.
  - [x] 38.2 Remove competing raw `input`/`select`/`textarea` element rules from `forms-composer.css`, `legal-appeal.css`, `composer-legal.css`, and `detail-comments.css`, and replace remaining raw submit `<button>` tags in templates with `{{ ui_button(...) }}`.
  - [x] 38.3 Create `themes/default/assets/dist/modules/{UiSelect,UiInput,UiTextarea}.js` (`<= 300` lines each, zero comments, zero `innerHTML`, strict `dataset` isolation), register in `themes/default/theme.json`, and run `php bin/console assets:publish`.

- [x] **Phase 39 — Architecture, Unit & Feature Verification:**
  - [x] 39.1 Update `CodebaseArchitectureTest` to verify that `resources/views/components/form/{input,select,textarea,checkbox}.twig` emit custom `.ui-*-shell` wrappers and that no CSS file styles bare `select` dropdowns natively.
  - [x] 39.2 Add `Tests\Feature\View\UiComponentLibraryFeatureTest` verifying custom `ui_select`, `ui_input` (`text`, `email`, `password`, `search`, `number`, `hidden`), `ui_textarea`, `ui_checkbox` (`checkbox` & `switch`), and `ui_button` across `themes/default`, `themes/admin-default`, and extensions.

- [x] **Phase 40 — Live Headless Browser E2E Verification (`v1.5.0`):**
  - [x] 40.1 Execute live headless Chromium browser tests against a running server verifying `UiSelect` dropdown open/option selection/search/keyboard navigation, `UiInput` password toggle/number stepper/search clear, `UiTextarea` live counter, `AdminSidebar` 3-state switching (`expanded`/`icons`/`collapsed`), `ThemeToggle` palette switching, and zero console/page errors.
