<?php

declare(strict_types=1);

namespace Extensions\Feed\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Hooks\HookContext;
use Extensions\Feed\Services\FeedService;

final readonly class FeedInvalidateListener implements ActionListenerInterface
{
    public function __construct(
        private FeedService $feedService,
    ) {}

    public function handle(HookContext $context): mixed
    {
        $this->feedService->clearCache();

        return null;
    }
}
