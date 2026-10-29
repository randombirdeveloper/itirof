<?php

declare(strict_types=1);

namespace Extensions\Performance\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Hooks\HookContext;
use Extensions\Performance\Enums\PerformanceIcon;
use Extensions\Performance\Enums\PerformancePermission;
use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\Repositories\PerformanceSettingRepository;

final readonly class PerformanceDashboardWidgetListener implements FilterListenerInterface
{
    public function __construct(
        private PerformanceSettingRepository $settingRepo = new PerformanceSettingRepository(),
        private ?TranslatorInterface $translator = null,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $widgets = is_array($value) ? $value : [];
        $settings = $this->settingRepo->getMap();
        $hits = $this->settingRepo->num($settings, PerformanceSettingKey::CACHE_HITS->value, 0);
        $misses = $this->settingRepo->num($settings, PerformanceSettingKey::CACHE_MISSES->value, 0);
        $total = $hits + $misses;
        $ratio = $total > 0 ? (int) round(($hits / $total) * 100) : 0;

        $widgets[] = new DashboardWidget(
            key: 'performance_cache_ratio',
            label: $this->translator?->get('ext.performance.admin.cache_hit_ratio') ?? 'Cache Hit Ratio',
            value: $ratio . '%',
            icon: PerformanceIcon::BOLT->value,
            tone: 'success',
            permission: PerformancePermission::VIEW->value,
            priority: 45,
            extensionNamespace: 'Extensions\\Performance',
        );

        return $widgets;
    }
}
