<?php

declare(strict_types=1);

namespace Extensions\Performance\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Performance\DTO\PerformanceActionResponse;
use Extensions\Performance\Enums\PerformanceLang;
use Extensions\Performance\Enums\PerformanceRoute;
use Extensions\Performance\Enums\PerformanceSettingKey;
use Extensions\Performance\PerformanceProvider;
use Extensions\Performance\Repositories\PerformanceSettingRepository;
use Extensions\Performance\Repositories\WebVitalsMetricRepository;
use Extensions\Performance\Services\PageCacheService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PerformanceAdminController
{
    public const string ADMIN_VIEW = 'admin/performance.twig';

    public function __construct(
        private PerformanceSettingRepository $settingRepo,
        private WebVitalsMetricRepository $metricRepo,
        private PageCacheService $pageCache,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $settings = $this->settingRepo->getMap();
        $vitalsSummary = $this->metricRepo->getSummary();
        $recentMetrics = $this->metricRepo->recent(20);

        $hits = $this->settingRepo->num($settings, PerformanceSettingKey::CACHE_HITS->value, 0) + $this->pageCache->liveHits();
        $misses = $this->settingRepo->num($settings, PerformanceSettingKey::CACHE_MISSES->value, 0) + $this->pageCache->liveMisses();
        $total = $hits + $misses;
        $hitRatio = $total > 0 ? (int) round(($hits / $total) * 100) : 0;

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => PerformanceRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(PerformanceLang::ADMIN_TITLE->value, [], $locale, PerformanceProvider::VENDOR_NAMESPACE),
                'page_icon' => PerformanceRoute::ADMIN_INDEX->icon(),
                'settings' => $settings,
                'vitals_summary' => $vitalsSummary,
                'recent_metrics' => $recentMetrics,
                'cache_hits' => $hits,
                'cache_misses' => $misses,
                'cache_hit_ratio' => $hitRatio,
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

    public function updateSettings(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $body = is_array($httpRequest->getParsedBody()) ? $httpRequest->getParsedBody() : [];

        $this->settingRepo->upsert(
            PerformanceSettingKey::PAGE_CACHE_ENABLED->value,
            !empty($body[PerformanceSettingKey::PAGE_CACHE_ENABLED->value]) ? '1' : '0',
        );

        $ttl = isset($body[PerformanceSettingKey::PAGE_CACHE_TTL->value]) && is_numeric($body[PerformanceSettingKey::PAGE_CACHE_TTL->value])
            ? (string) ((int) $body[PerformanceSettingKey::PAGE_CACHE_TTL->value])
            : '3600';
        $this->settingRepo->upsert(PerformanceSettingKey::PAGE_CACHE_TTL->value, $ttl);

        $this->settingRepo->upsert(
            PerformanceSettingKey::SPECULATION_RULES_ENABLED->value,
            !empty($body[PerformanceSettingKey::SPECULATION_RULES_ENABLED->value]) ? '1' : '0',
        );

        $mode = isset($body[PerformanceSettingKey::SPECULATION_MODE->value]) && is_string($body[PerformanceSettingKey::SPECULATION_MODE->value])
            ? $body[PerformanceSettingKey::SPECULATION_MODE->value]
            : 'moderate';
        $this->settingRepo->upsert(PerformanceSettingKey::SPECULATION_MODE->value, $mode);

        $this->settingRepo->upsert(
            PerformanceSettingKey::WEB_VITALS_ENABLED->value,
            !empty($body[PerformanceSettingKey::WEB_VITALS_ENABLED->value]) ? '1' : '0',
        );

        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'performance.settings_update']);

        $msg = $this->translator->get(PerformanceLang::SETTINGS_SAVED->value, [], null, PerformanceProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'updateSettings', $msg);
    }

    private function respondRedirect(ServerRequestInterface $request, string $action, string $message): ResponseInterface
    {
        $target = $this->router?->url(PerformanceRoute::ADMIN_INDEX->value) ?? '/en/admin/performance';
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
