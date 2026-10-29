<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Seeders;

use App\Contracts\SeederInterface;
use Extensions\TwoFactor\Repositories\TwoFactorSettingRepository;

final readonly class TwoFactorDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private TwoFactorSettingRepository $settings = new TwoFactorSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            'issuer' => 'CampusConfess',
            'require_for_admins' => '0',
            'recovery_code_count' => '8',
        ];
        $existing = $this->settings->allKeyValue();
        foreach ($defaults as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                $this->settings->upsert($key, $value);
            }
        }
    }
}
