# Multisite & Franchise Subdomain Network Specification (`v1.8.0`)

This document is the binding implementation plan for the generic core site-context infrastructure and the `extensions/franchise` (`vendor/franchise`) subdomain network extension. Every rule in `agent.md` applies without exception.

---

## 1. Domain-Free Core Site Context (`app/`)

To keep the core 100% domain-agnostic (`agent.md` §1, §21), `app/` knows nothing about schools, franchises, or confessions. It provides only a generic **Site Context** mechanism:

- `App\Contracts\SiteContextInterface` & `App\Support\SiteContext`: holds `siteKey` (`default` on root), `tablePrefix` (`''` on root, `s{id}_` on child sites), `baseUrl`, `cacheNamespace`, `uploadSubdir`, and `isPrimary`.
- **Single-Point Table Prefixing:** `ConnectionManager::table()` and `SchemaBuilder` apply `SiteContextInterface::prefixTable(string $table)` whenever a `SiteContextInterface` with a non-empty `tablePrefix` is active and the table is not pinned as global. Because architecture rules already forbid raw SQL and direct table queries outside `ConnectionManager`/`SchemaBuilder`, every ORM entity and repository automatically scopes to the active site's tables.
- **Cache & Upload Isolation:** `RedisCache` and `FileCache` include `SiteContextInterface::cacheNamespace()` in key scoping so RBAC permissions, view caches, and rate limits never leak across subdomains. `Uploader` resolves paths under the active site's `uploadSubdir`.
- **Trusted Host Validation:** `ConfigKey::TRUSTED_HOSTS` (`FileConfig` / `config/app.php`) validates the incoming `Host` header against configured root domain and wildcard patterns (`example.com,*.example.com`).
- **Two-Stage Extension Boot (`HookName::SITE_RESOLVE`):** `ManifestValidator` accepts an optional `"scope": "platform" | "site"` key (default `"site"`). `ExtensionRuntime::bootAttached()` boots `platform`-scoped extensions first, dispatches `HookName::SITE_RESOLVE` (`site.resolve`) filter hook so a platform extension can resolve the incoming host into a `SiteContext`, and then boots `site`-scoped extensions in the resolved site context. When no platform extension is attached, everything runs as a single site with zero overhead.

---

## 2. Franchise Extension (`extensions/franchise` — `vendor/franchise`)

- **Namespace:** `Extensions\Franchise`, `"scope": "platform"` in `extension.json`.
- **Tables (`FranchiseTable`, always unprefixed master tables):**
  - `fr_sites` (`FranchiseSite`): `id`, `subdomain` (unique), `table_prefix` (unique, `s{id}_`), `title`, `owner_user_id`, `owner_email`, `status` (`FranchiseSiteStatus`: `provisioning`, `active`, `suspended`, `closed`, `failed`), `provisioning_step`, `closed_at`, timestamps, `version`.
  - `fr_applications` (`FranchiseApplication`): `id`, `subdomain`, `title`, `applicant_name`, `applicant_email`, `message`, `status` (`FranchiseApplicationStatus`: `pending`, `approved`, `rejected`), `ip_hash`, timestamps, `version`.
  - `fr_tokens` (`FranchiseSsoToken`): `id`, `site_id`, `operator_user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`.
  - `fr_settings` (`FranchiseSetting`): `root_domain`, `network_mode` (`FranchiseNetworkMode`: `general_hub`, `directory_only`), `allow_applications`, `reserved_subdomains`, `allowed_extensions`, `wizard_completed`.

---

## 3. Setup Prompt, Subdomain Lifecycle, and Master Control

1. **Setup Mode Choice ("Genel İtiraf Sistemi İster misiniz?"):**
   - When `vendor/franchise` is detached, the installation runs as a standalone single-school/single-community site.
   - When `vendor/franchise` is attached, the setup card in the admin panel (`/tr/yonetim/bayilik`, `/en/admin/franchises`) and CLI (`franchise:setup`) asks whether the root domain (`itirof.com`) should run as a **General Confession Hub (`general_hub`)** alongside subdomains (`ege.itirof.com`, `ytu.itirof.com`) or as a **Franchise Directory & Application Portal (`directory_only`)**.
2. **Subdomain Validation & Reservation:**
   - Enforces `^[a-z0-9](?:[a-z0-9-]{1,28}[a-z0-9])$`, blocks reserved labels (`www`, `admin`, `yonetim`, `api`, `mail`, `cdn`, `assets`, `static`, `root`, `support`), and runs `ContentScreenerInterface::screen()` so banned words cannot be registered as subdomains.
3. **Idempotent Site Provisioning (`FranchiseProvisioner`):**
   - Allocates `s{id}_` table prefix, runs core and allowed extension migrations against the prefixed schema, seeds default roles/permissions and site owner account, and transitions status to `active`.
4. **Tenant Independence & Master Override:**
   - Each subdomain has its own isolated tables, moderation queues, settings, and admin panel managed by its subdomain owner.
   - The root site owner (master admin with `franchise.manage`) can **edit** any subdomain's metadata/owner, **suspend** (`503` localized notice) or **close** (`410` localized notice) or **reactivate** any subdomain at any time, and generate a single-use, 60-second, host-bound SSO token (`fr_tokens`) to enter and manage a subdomain's admin panel directly (`SecurityEvent::EXTENSION_ACTION` audited on both master and tenant).
- **Public & Admin Routes (`FranchiseRoute`):**
  - Public: `FranchiseRoute::DIRECTORY` (`/tr/topluluklar`, `/en/communities`), `FranchiseRoute::APPLY` (`POST`), `FranchiseRoute::SSO_CONSUME` (`GET`).
  - Admin (`isAdmin: true`, `pageName: FranchiseRoute::ADMIN_INDEX`): setup/settings, application review (approve & provision / reject), site management (create, edit, suspend, activate, close, SSO manage link). Permissions: `franchise.view`, `franchise.manage`, `franchise.settings`.
