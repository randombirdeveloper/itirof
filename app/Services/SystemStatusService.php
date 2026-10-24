<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ConfigInterface;
use App\Enums\LangKey;
use App\Enums\Locale;

final readonly class SystemStatusService
{
    public function __construct(
        private ConfigInterface $config,
    ) {}

    public function check(Locale $locale): array
    {
        return [
            'status' => LangKey::COMMON_STATUS_OK->value,
            'environment' => $this->config->environment()->value,
            'locale' => $locale->value,
        ];
    }
}
