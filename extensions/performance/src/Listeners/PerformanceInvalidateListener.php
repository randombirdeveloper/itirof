<?php

declare(strict_types=1);

namespace Extensions\Performance\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Hooks\HookContext;
use Extensions\Performance\Services\PageCacheService;

final readonly class PerformanceInvalidateListener implements ActionListenerInterface
{
    public function __construct(
        private PageCacheService $pageCache,
    ) {}

    public function handle(HookContext $context): mixed
    {
        $this->pageCache->purge();

        return null;
    }
}
