<?php

declare(strict_types=1);

namespace Extensions\Backup\Services;

use App\Contracts\ScheduledTaskInterface;

final readonly class ScheduledBackupTask implements ScheduledTaskInterface
{
    public function __construct(
        private BackupService $backup,
    ) {}

    public function key(): string
    {
        return 'backup.scheduled';
    }

    public function cronExpression(): string
    {
        $settings = $this->backup->settingsMap();
        $expr = $settings['cron_expression'] ?? '0 3 * * *';

        return is_string($expr) && trim($expr) !== '' ? trim($expr) : '0 3 * * *';
    }

    public function run(): void
    {
        $this->backup->createArchive('scheduled', null);
    }
}
