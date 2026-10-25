<?php

declare(strict_types=1);

namespace Extensions\Example\Listeners;

use App\Contracts\ActionListenerInterface;
use App\Contracts\ViewRendererInterface;
use App\Hooks\HookContext;
use App\View\TwigRenderer;
use Extensions\Example\Enums\ExampleView;

final readonly class HeaderBadge implements ActionListenerInterface
{
    public function __construct(
        private ViewRendererInterface $view = new TwigRenderer(),
    ) {}

    public function handle(HookContext $context): string
    {
        return $this->view->render(ExampleView::BADGE->value);
    }
}
