<?php

declare(strict_types=1);

namespace Extensions\Backup\Services;

use App\Config\FileConfig;
use App\Contracts\AuditLoggerInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\UserRepositoryInterface;
use App\Entities\User;
use App\Enums\ConfigKey;
use App\Enums\SecurityEvent;
use App\Repositories\UserRepository;
use Extensions\Backup\DTO\Request\UpdateBackupSettingsRequest;
use Extensions\Backup\Entities\BackupArchive;
use Extensions\Backup\Enums\BackupColumn;
use Extensions\Backup\Repositories\BackupArchiveRepository;
use Extensions\Backup\Repositories\BackupSettingRepository;
use ZipArchive;

final readonly class BackupService
{
    public function __construct(
        private BackupArchiveRepository $archives,
        private BackupSettingRepository $settings,
        private ConfigInterface $config,
        private AuditLoggerInterface $audit,
        private FileConfig $fileConfig = new FileConfig(),
        private UserRepositoryInterface $users = new UserRepository(),
    ) {}

    public function createArchive(string $label = 'manual', ?int $actorId = null): BackupArchive
    {
        $cleanLabel = trim((string) preg_replace('/[^a-zA-Z0-9_-]/', '-', $label), '-') ?: 'manual';
        $ndjsonLines = [];
        $recordCount = 0;

        foreach ($this->users->findAllWithRoles() as $user) {
            if ($user instanceof User) {
                $ndjsonLines[] = (string) json_encode([
                    'table' => 'users',
                    'id' => $user->id(),
                    'email' => $user->email(),
                    'name' => $user->name(),
                    'status' => $user->status()->value,
                ]);
                ++$recordCount;
            }
        }
        foreach ($this->settings->allKeyValue() as $key => $val) {
            $ndjsonLines[] = (string) json_encode(['table' => 'bk_settings', 'setting_key' => $key, 'setting_value' => $val]);
            ++$recordCount;
        }

        $ndjsonPayload = implode("\n", $ndjsonLines);
        $manifest = [
            'version' => '1.0',
            'label' => $cleanLabel,
            'created_at' => gmdate('c'),
            'record_count' => $recordCount,
            'ndjson_sha256' => hash('sha256', $ndjsonPayload),
        ];

        $encryptedBytes = $this->encryptPayload($this->packBundle($manifest, $ndjsonPayload));
        $checksum = hash('sha256', $encryptedBytes);
        $filename = sprintf('backup-%s-%s-%s.bkenc', gmdate('Ymd-His'), $cleanLabel, substr(bin2hex(random_bytes(4)), 0, 8));
        $dir = $this->backupDirectory();
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        file_put_contents($dir . '/' . $filename, $encryptedBytes, LOCK_EX);

        $archive = $this->archives->save((new BackupArchive())->fill([
            BackupColumn::FILENAME->value => $filename,
            BackupColumn::LABEL->value => $cleanLabel,
            BackupColumn::SIZE_BYTES->value => strlen($encryptedBytes),
            BackupColumn::CHECKSUM_SHA256->value => $checksum,
            BackupColumn::RECORD_COUNT->value => $recordCount,
            BackupColumn::CREATED_BY->value => $actorId,
        ]));

        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $actorId, [
            'extension' => 'vendor/backup',
            'action' => 'create_archive',
            'filename' => $filename,
            'checksum' => $checksum,
        ]);

        if (($this->settingsMap()['auto_prune'] ?? '1') === '1') {
            $this->pruneExpired();
        }

        return $archive;
    }

    public function verifyAndDecrypt(BackupArchive $archive): ?array
    {
        $filename = $archive->filename();
        $filePath = $this->backupDirectory() . '/' . $filename;
        if ($filename === '' || basename($filename) !== $filename || !is_file($filePath)) {
            return null;
        }
        $encrypted = (string) file_get_contents($filePath);
        if (!hash_equals($archive->checksumSha256(), hash('sha256', $encrypted))) {
            return null;
        }
        $plainBundle = $this->decryptPayload($encrypted);

        return $plainBundle !== null ? $this->unpackBundle($plainBundle) : null;
    }

    public function deleteById(int $id, ?int $actorId = null): bool
    {
        $archive = $this->archives->findById($id);
        if ($archive === null) {
            return false;
        }
        $filename = $archive->filename();
        if ($filename !== '' && basename($filename) === $filename) {
            $path = $this->backupDirectory() . '/' . $filename;
            if (is_file($path)) {
                unlink($path);
            }
        }
        $this->archives->deleteArchive($archive);
        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $actorId, [
            'extension' => 'vendor/backup',
            'action' => 'delete_archive',
            'filename' => $filename,
        ]);

        return true;
    }

    public function pruneExpired(): int
    {
        $rawRetention = $this->settingsMap()['retention_count'] ?? '5';
        $retention = max(1, min(50, is_numeric($rawRetention) ? (int) $rawRetention : 5));
        $index = 0;
        $pruned = 0;
        foreach ($this->archives->findAllNewestFirst() as $row) {
            if ($row instanceof BackupArchive) {
                ++$index;
                if ($index > $retention && $row->id() !== null && $this->deleteById($row->id(), null)) {
                    ++$pruned;
                }
            }
        }

        return $pruned;
    }

    public function listForAdmin(): array
    {
        $items = [];
        foreach ($this->archives->findRecent(40) as $row) {
            if ($row instanceof BackupArchive) {
                $items[] = [
                    'id' => (int) ($row->id() ?? 0),
                    'filename' => $row->filename(),
                    'label' => $row->labelText(),
                    'size_bytes' => $row->sizeBytes(),
                    'checksum_sha256' => $row->checksumSha256(),
                    'record_count' => $row->recordCount(),
                    'created_at' => $row->createdAt(),
                ];
            }
        }

        return [
            'archives' => $items,
            'archive_count' => $this->archives->countAll(),
            'settings' => $this->settingsMap(),
        ];
    }

    public function saveSettings(?int $actorId, UpdateBackupSettingsRequest $dto): array
    {
        $retention = max(1, min(50, $dto->retention_count));
        $cron = trim($dto->cron_expression) !== '' ? trim($dto->cron_expression) : '0 3 * * *';
        $autoPrune = in_array(strtolower($dto->auto_prune), ['1', 'true', 'yes', 'on'], true) ? '1' : '0';

        $this->settings->upsert('retention_count', (string) $retention);
        $this->settings->upsert('cron_expression', $cron);
        $this->settings->upsert('auto_prune', $autoPrune);
        $this->audit->record(SecurityEvent::EXTENSION_ACTION, $actorId, [
            'extension' => 'vendor/backup',
            'action' => 'update_settings',
        ]);

        return $this->settingsMap();
    }

    public function settingsMap(): array
    {
        $stored = $this->settings->allKeyValue();

        return [
            'retention_count' => is_string($stored['retention_count'] ?? null) ? $stored['retention_count'] : '5',
            'cron_expression' => is_string($stored['cron_expression'] ?? null) ? $stored['cron_expression'] : '0 3 * * *',
            'auto_prune' => is_string($stored['auto_prune'] ?? null) ? $stored['auto_prune'] : '1',
        ];
    }

    public function countArchives(): int
    {
        return $this->archives->countAll();
    }

    private function backupDirectory(): string
    {
        return $this->fileConfig->path(FileConfig::STORAGE, 'backups');
    }

    private function packBundle(array $manifest, string $ndjson): string
    {
        if (class_exists(ZipArchive::class) && is_string($tmpFile = tempnam(sys_get_temp_dir(), 'bkzip_'))) {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFromString('manifest.json', (string) json_encode($manifest));
                $zip->addFromString('data.ndjson', $ndjson);
                $zip->close();
                $bytes = (string) file_get_contents($tmpFile);
                unlink($tmpFile);

                return $bytes;
            }
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }

        return (string) json_encode(['manifest' => $manifest, 'ndjson' => $ndjson]);
    }

    private function unpackBundle(string $bundleBytes): ?array
    {
        if (class_exists(ZipArchive::class) && str_starts_with($bundleBytes, "PK\x03\x04") && is_string($tmpFile = tempnam(sys_get_temp_dir(), 'bkunz_'))) {
            file_put_contents($tmpFile, $bundleBytes);
            $zip = new ZipArchive();
            if ($zip->open($tmpFile) === true) {
                $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
                $ndjson = (string) $zip->getFromName('data.ndjson');
                $zip->close();
                unlink($tmpFile);

                return is_array($manifest) ? ['manifest' => $manifest, 'ndjson' => $ndjson] : null;
            }
            if (is_file($tmpFile)) {
                unlink($tmpFile);
            }
        }
        $decoded = json_decode($bundleBytes, true);

        return is_array($decoded) && is_array($decoded['manifest'] ?? null) && is_string($decoded['ndjson'] ?? null)
            ? ['manifest' => $decoded['manifest'], 'ndjson' => $decoded['ndjson']]
            : null;
    }

    private function encryptPayload(string $plainBytes): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return $nonce . sodium_crypto_secretbox($plainBytes, $nonce, $this->deriveKey());
    }

    private function decryptPayload(string $encryptedBytes): ?string
    {
        if (strlen($encryptedBytes) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($encryptedBytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($encryptedBytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $this->deriveKey());

        return is_string($plain) ? $plain : null;
    }

    private function deriveKey(): string
    {
        return hash('sha256', 'backup:' . $this->config->getString(ConfigKey::APP_KEY, 'default-framework-backup-key-material'), true);
    }
}
