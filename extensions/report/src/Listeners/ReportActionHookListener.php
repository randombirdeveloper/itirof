<?php

declare(strict_types=1);

namespace Extensions\Report\Listeners;

use App\Contracts\ViewRendererInterface;
use App\Hooks\HookContext;
use App\View\TwigRenderer;
use Extensions\Report\Services\ReportService;

final readonly class ReportActionHookListener
{
    public const string BUTTON_VIEW = 'partials/report-button.twig';

    public function __construct(
        private ReportService $service = new ReportService(),
        private ViewRendererInterface $view = new TwigRenderer(),
    ) {}

    public function __invoke(HookContext $context): void
    {
        if (!$this->service->getSettings()['enabled']) {
            return;
        }
        $targetType = $context->get('target_type');
        $targetId = $context->get('target_id');
        if (!is_string($targetType) || $targetType === '' || !is_numeric($targetId)) {
            if (is_numeric($context->get('comment_id'))) {
                $targetType = 'comment';
                $targetId = $context->get('comment_id');
            } elseif (is_numeric($context->get('ship_id'))) {
                $targetType = 'ship';
                $targetId = $context->get('ship_id');
            } elseif (is_numeric($context->get('confession_id'))) {
                $targetType = 'confession';
                $targetId = $context->get('confession_id');
            }
        }
        if (!is_string($targetType) || $targetType === '' || !is_numeric($targetId) || (int) $targetId <= 0) {
            return;
        }

        echo $this->view->render(self::BUTTON_VIEW, [
            'target_type' => $targetType,
            'target_id' => (int) $targetId,
        ]);
    }
}
