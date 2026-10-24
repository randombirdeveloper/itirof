<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Hooks\HookContext;
use Extensions\Pagebuilder\Services\LayoutRenderer;

final readonly class LayoutSlotListener implements ActionListenerInterface
{
    public function __construct(
        private LayoutRenderer $renderer,
    ) {}

    public function handle(HookContext $context): string
    {
        $slot = $context->getString('slot');

        return $this->renderer->renderPublishedSlot($slot, slotContext: $context->all());
    }
}
