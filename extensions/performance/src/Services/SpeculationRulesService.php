<?php

declare(strict_types=1);

namespace Extensions\Performance\Services;

use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\Repositories\PerformanceSettingRepository;

final readonly class SpeculationRulesService
{
    public function __construct(
        private PerformanceSettingRepository $settingRepo = new PerformanceSettingRepository(),
    ) {}

    public function isEnabled(): bool
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->bool($settings, PerformanceSettingKey::SPECULATION_RULES_ENABLED->value, true);
    }

    public function mode(): string
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->str($settings, PerformanceSettingKey::SPECULATION_MODE->value, 'conservative');
    }

    public function renderScript(?string $nonce = null): string
    {
        if (!$this->isEnabled()) {
            return '';
        }

        $eagerness = match ($this->mode()) {
            'eager' => 'eager',
            'moderate' => 'moderate',
            default => 'conservative',
        };

        $rules = [
            'prefetch' => [
                [
                    'source' => 'document',
                    'where' => [
                        'and' => [
                            ['href_matches' => '/*'],
                            ['not' => ['href_matches' => '/admin*']],
                            ['not' => ['href_matches' => '/yonetim*']],
                            ['not' => ['href_matches' => '/actions*']],
                            ['not' => ['href_matches' => '/islemler*']],
                            ['not' => ['href_matches' => '/api*']],
                            ['not' => ['href_matches' => '/*logout*']],
                            ['not' => ['href_matches' => '/*cikis*']],
                        ],
                    ],
                    'eagerness' => $eagerness,
                ],
            ],
            'prerender' => [
                [
                    'source' => 'document',
                    'where' => [
                        'and' => [
                            ['href_matches' => '/*'],
                            ['not' => ['href_matches' => '/admin*']],
                            ['not' => ['href_matches' => '/yonetim*']],
                            ['not' => ['href_matches' => '/actions*']],
                            ['not' => ['href_matches' => '/islemler*']],
                            ['not' => ['href_matches' => '/api*']],
                            ['not' => ['href_matches' => '/*logout*']],
                            ['not' => ['href_matches' => '/*cikis*']],
                        ],
                    ],
                    'eagerness' => 'conservative',
                ],
            ],
        ];

        $json = json_encode($rules, JSON_UNESCAPED_SLASHES);
        $nonceAttr = $nonce !== null && $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';

        return '<script type="speculationrules"' . $nonceAttr . '>' . $json . '</script>';
    }
}
