<?php

declare(strict_types=1);

namespace Extensions\Performance\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Admin\DashboardWidget;
use App\Hooks\HookContext;
use Extensions\Performance\Enums\PerformanceLang;
use Extensions\Performance\Enums\PerformancePermission;
use Extensions\Performance\Enums\PerformanceRoute;
use Extensions\Performance\PerformanceProvider;
use Extensions\Performance\Services\PageCacheService;

final readonly class PerformanceDashboardWidgetListener implements FilterListenerInterface
{
    public function __construct(
        private PageCacheService $pageCache,
        private TranslatorInterface $translator,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $widgets = is_array($value) ? $value : [];
        $stats = $this->pageCache->getCacheStats();
        $ratio = is_int($stats['ratio'] ?? null) ? $stats['ratio'] : 0;

        $widgets[] = new DashboardWidget(
            key: 'performance_cache_ratio',
            label: $this->translator->get(PerformanceLang::ADMIN_NAV_LABEL->value, [], null, PerformanceProvider::VENDOR_NAMESPACE),
            value: $ratio . '%',
            icon: PerformanceRoute::ADMIN_INDEX->icon(),
            tone: 'success',
            permission: PerformancePermission::VIEW->value,
            priority: 45,
            extensionNamespace: PerformanceProvider::EXTENSION_NAMESPACE,
        );

        return $widgets;
    }
}
