<?php

declare(strict_types=1);

namespace Extensions\Report\Listeners;

use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Hooks\HookContext;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\View\TwigRenderer;
use Extensions\Report\Enums\ReportRoute;
use Extensions\Report\Services\ReportService;

final class ReportModalHookListener
{
    public const string MODAL_VIEW = 'partials/report-modal.twig';
    private bool $rendered = false;

    public function __construct(
        private readonly ReportService $service = new ReportService(),
        private readonly ViewRendererInterface $view = new TwigRenderer(),
        private readonly TranslatorInterface $translator = new Translator(),
        private readonly ?RouterInterface $router = new Router(),
    ) {}

    public function __invoke(HookContext $context): void
    {
        if ($this->rendered || !$this->service->getSettings()['enabled']) {
            return;
        }
        $locale = $this->translator->locale();
        $categories = $this->service->getActiveCategories($locale);
        if ($categories === []) {
            return;
        }
        $submitUrl = '';
        if ($this->router !== null && isset($this->router->routes()[ReportRoute::SUBMIT->value])) {
            $submitUrl = $this->router->url(ReportRoute::SUBMIT->value, [], $locale);
        }
        if ($submitUrl === '') {
            return;
        }

        $options = [];
        foreach ($categories as $c) {
            if (is_array($c)) {
                $options[] = [
                    'value' => is_scalar($c['id'] ?? null) ? (string) $c['id'] : '',
                    'label' => is_scalar($c['name'] ?? null) ? (string) $c['name'] : '',
                ];
            }
        }

        $this->rendered = true;
        echo $this->view->render(self::MODAL_VIEW, [
            'report_submit_url' => $submitUrl,
            'report_category_options' => $options,
        ]);
    }
}
