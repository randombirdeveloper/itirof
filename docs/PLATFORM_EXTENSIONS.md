# Platform Extensions Specification (`media`, `notification`, `two-factor`, `backup`)

Binding specification for the four modular platform extensions (`Phases 79–82`). Each extension is self-contained in `extensions/<slug>/`, owns its backed enums, tables, entities, repositories, services, DTOs, controllers, views, assets, and translations (`en`/`tr`), and obeys strict core isolation (`agent.md` §1, §21).

---

## 1. Media Library Extension (`extensions/media` — `vendor/media`)

- **Tables (`MediaTable`):** `md_items`, `md_item_translations`, `md_variants`, `md_settings`.
- **Entities & Repositories:** `MediaItem`, `MediaItemTranslation`, `MediaVariant`, `MediaSetting` and matching repositories.
- **Permissions (`MediaPermission`):** `media.view`, `media.upload`, `media.delete`, `media.settings`.
- **Routes (`MediaRoute`, `isAdmin: true` under `ADMIN_DIR`):** `media.admin.index` (`media`), `media.admin.upload` (`media/upload`), `media.admin.update` (`media/update`), `media.admin.delete` (`media/delete`), `media.admin.settings` (`media/settings`).
- **Security & Processing:**
  - Uploads delegate validation and MIME sniffing to core `UploaderInterface`.
  - Image sanitization strips EXIF/GPS metadata and re-encodes raster images (`jpeg`, `png`, `webp`) or queues variant generation (`GenerateMediaVariantsJob`) via `QueueInterface`.
  - Prop options source `media.items` (`MediaOptionsSource` implementing `PropOptionsSourceInterface`) exposes uploaded media to Pagebuilder without modifying core `PropType`.

---

## 2. Notification Center Extension (`extensions/notification` — `vendor/notification`)

- **Core Hook (`HookName::NOTIFICATION_DISPATCH`):** Generic action hook carrying payload (`recipient_user_id`, `type`, `title_key`, `body_key`, `params`, `target_url`). No-op when `vendor/notification` is detached.
- **Tables (`NotificationTable`):** `nt_notifications`, `nt_preferences`, `nt_settings`.
- **Entities & Repositories:** `NotificationItem`, `NotificationPreference`, `NotificationSetting` and matching repositories.
- **Permissions (`NotificationPermission`):** `notification.view`, `notification.manage`.
- **Routes (`NotificationRoute`):**
  - Public/User: `notification.feed` (`GET`), `notification.read` (`POST`), `notification.read_all` (`POST`), `notification.preferences` (`POST`).
  - Admin (`isAdmin: true`): `notification.admin.index` (`notifications`), `notification.admin.broadcast` (`notifications/broadcast`), `notification.admin.settings` (`notifications/settings`).
- **Delivery:** Renders header notification bell widget via `HookName::HEADER_AFTER` and polls via short ETag-aware JSON fetch (`NotificationBell.js`, zero SSE worker locking).

---

## 3. Two-Factor Authentication Extension (`extensions/two-factor` — `vendor/two-factor`)

- **Core Hook (`HookName::AUTH_CHALLENGE`):** Filter hook invoked after primary credential check in `AuthService` and `AdminAuthService`.
- **Tables (`TwoFactorTable`):** `tf_secrets`, `tf_recovery_codes`, `tf_settings`.
- **Entities & Repositories:** `TwoFactorSecret`, `TwoFactorRecoveryCode`, `TwoFactorSetting` and matching repositories.
- **Permissions (`TwoFactorPermission`):** `twofactor.view`, `twofactor.manage`.
- **Routes (`TwoFactorRoute`):**
  - Challenge/Setup: `twofactor.challenge` (`GET`), `twofactor.verify` (`POST`), `twofactor.enroll` (`POST`), `twofactor.disable` (`POST`).
  - Admin (`isAdmin: true`): `twofactor.admin.index` (`two-factor`), `twofactor.admin.settings` (`two-factor/settings`), `twofactor.admin.reset_user` (`two-factor/reset-user`).
- **Cryptography & Security:**
  - RFC 6238 TOTP (`HMAC-SHA1`, 6 digits, 30s step, ±1 window) with `last_used_window` replay protection.
  - Shared TOTP secrets encrypted at rest with `sodium_crypto_secretbox` keyed from `APP_KEY`.
  - Recovery codes hashed with `PASSWORD_ARGON2ID` and consumed atomically once.

---

## 4. Backup & Recovery Extension (`extensions/backup` — `vendor/backup`)

- **Tables (`BackupTable`):** `bk_archives`, `bk_settings`.
- **Entities & Repositories:** `BackupArchive`, `BackupSetting` and matching repositories.
- **Permissions (`BackupPermission`):** `backup.view`, `backup.create`, `backup.delete`, `backup.settings`.
- **Routes (`BackupRoute`, `isAdmin: true`):** `backup.admin.index` (`backups`), `backup.admin.create` (`backups/create`), `backup.admin.delete` (`backups/delete`), `backup.admin.settings` (`backups/settings`).
- **ORM-Only Export & Encryption:**
  - Exports registered table entities in chunks into NDJSON + manifest inside a `ZipArchive`, then encrypts the archive via `sodium_crypto_secretbox` (`APP_KEY`-derived subkey) stored in `storage/backups`.
  - Scheduled backups register a `ScheduledTaskInterface` task (`backup.scheduled`) with retention pruning.

