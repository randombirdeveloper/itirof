<?php

declare(strict_types=1);

namespace Extensions\Backup\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Backup\Repositories\BackupSettingRepository;

final readonly class BackupDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private BackupSettingRepository $settings = new BackupSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            'retention_count' => '5',
            'cron_expression' => '0 3 * * *',
            'auto_prune' => '1',
        ];
        $existing = $this->settings->allKeyValue();
        foreach ($defaults as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                $this->settings->upsert($key, $value);
            }
        }
    }
}
