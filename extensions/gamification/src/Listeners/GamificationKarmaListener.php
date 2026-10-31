<?php

declare(strict_types=1);

namespace Extensions\Gamification\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Hooks\HookContext;
use Extensions\Gamification\Services\GamificationService;

final readonly class GamificationKarmaListener implements ActionListenerInterface
{
    public function __construct(
        private GamificationService $service = new GamificationService(),
    ) {}

    public function handle(HookContext $context): mixed
    {
        $alias = $context->get('author_alias');
        if (is_string($alias) && trim($alias) !== '') {
            $this->service->awardKarma($alias, 10);
        }

        return null;
    }
}
