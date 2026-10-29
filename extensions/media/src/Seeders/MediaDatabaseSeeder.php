<?php

declare(strict_types=1);

namespace Extensions\Media\Seeders;

use App\Contracts\SeederInterface;
use Extensions\Media\Repositories\MediaSettingRepository;

final readonly class MediaDatabaseSeeder implements SeederInterface
{
    public function __construct(
        private MediaSettingRepository $settings = new MediaSettingRepository(),
    ) {}

    public function run(): void
    {
        $defaults = [
            'max_size_kb' => '5120',
            'strip_exif' => '1',
            'generate_variants' => '1',
        ];

        $map = $this->settings->getMap();
        foreach ($defaults as $key => $val) {
            if (!isset($map[$key])) {
                $this->settings->upsert($key, $val);
            }
        }
    }
}

