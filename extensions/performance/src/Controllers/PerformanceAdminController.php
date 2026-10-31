<?php

declare(strict_types=1);

namespace Extensions\Performance\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Performance\DTO\PerformanceActionResponse;
use Extensions\Performance\DTO\Request\UpdatePerformanceSettingsRequest;
use Extensions\Performance\Enums\PerformanceLang;
use Extensions\Performance\Enums\PerformanceRoute;
use Extensions\Performance\PerformanceProvider;
use Extensions\Performance\Services\PageCacheService;
use Extensions\Performance\Services\WebVitalsService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PerformanceAdminController
{
    public const string ADMIN_VIEW = 'admin/performance.twig';

    public function __construct(
        private PageCacheService $pageCache,
        private WebVitalsService $webVitals,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
        private RequestDtoFactory $dtoFactory = new RequestDtoFactory(),
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $settings = $this->pageCache->getSettingsMap();
        $vitalsSummary = $this->webVitals->getSummary();
        $recentMetrics = $this->webVitals->recent(20);
        $stats = $this->pageCache->getCacheStats();

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => PerformanceRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(PerformanceLang::ADMIN_TITLE->value, [], $locale, PerformanceProvider::VENDOR_NAMESPACE),
                'page_icon' => PerformanceRoute::ADMIN_INDEX->icon(),
                'settings' => $settings,
                'vitals_summary' => $vitalsSummary,
                'recent_metrics' => $recentMetrics,
                'cache_hits' => $stats['hits'],
                'cache_misses' => $stats['misses'],
                'cache_hit_ratio' => $stats['ratio'],
            ],
        );
    }

    public function purgeCache(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->pageCache->purge();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'performance.cache_purge']);

        $msg = $this->translator->get(PerformanceLang::CACHE_PURGED->value, [], null, PerformanceProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'purgeCache', $msg);
    }

    public function updateSettings(ServerRequestInterface $httpRequest, ?UpdatePerformanceSettingsRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(UpdatePerformanceSettingsRequest::class, $httpRequest);
        if ($dto instanceof UpdatePerformanceSettingsRequest) {
            $this->pageCache->updateSettings($dto);
        }

        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'performance.settings_update']);

        $msg = $this->translator->get(PerformanceLang::SETTINGS_SAVED->value, [], null, PerformanceProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'updateSettings', $msg);
    }

    private function respondRedirect(ServerRequestInterface $request, string $action, string $message): ResponseInterface
    {
        $target = $this->router?->url(PerformanceRoute::ADMIN_INDEX->value) ?? '/' . $this->translator->locale()->value;
        $dto = new PerformanceActionResponse($action, $message, true);

        return $this->responder->respondOrRedirect(
            $request,
            $dto,
            HttpStatus::OK,
            $target,
            $this->session,
            $message,
        );
    }

    private function actorId(ServerRequestInterface $request): int
    {
        $attr = $request->getAttribute('user_id');

        return is_numeric($attr) ? (int) $attr : 0;
    }
}
