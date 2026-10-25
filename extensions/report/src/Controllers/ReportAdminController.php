<?php

declare(strict_types=1);

namespace Extensions\Report\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Report\DTO\Request\DeleteReportCategoryRequest;
use Extensions\Report\DTO\Request\ResolveReportCaseRequest;
use Extensions\Report\DTO\Request\StoreReportCategoryRequest;
use Extensions\Report\DTO\Request\ToggleReportCategoryRequest;
use Extensions\Report\DTO\Request\UpdateReportSettingsRequest;
use Extensions\Report\DTO\Response\ReportActionResponse;
use Extensions\Report\Enums\ReportCaseStatus;
use Extensions\Report\Enums\ReportLang;
use Extensions\Report\Enums\ReportRoute;
use Extensions\Report\ReportProvider;
use Extensions\Report\Services\ReportService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ReportAdminController
{
    public const string ADMIN_VIEW = 'pages/report-admin.twig';

    public function __construct(
        private ReportService $service,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?AuditLoggerInterface $audit = null,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->service->listForAdmin($locale);

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => ReportRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(ReportLang::ADMIN_TITLE->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
                'home_url' => $this->url(RouteName::HOME->value),
                'report_resolve_url' => $this->url(ReportRoute::ADMIN_RESOLVE->value),
                'report_category_store_url' => $this->url(ReportRoute::ADMIN_CATEGORY_STORE->value),
                'report_category_toggle_url' => $this->url(ReportRoute::ADMIN_CATEGORY_TOGGLE->value),
                'report_category_delete_url' => $this->url(ReportRoute::ADMIN_CATEGORY_DELETE->value),
                'report_settings_url' => $this->url(ReportRoute::ADMIN_SETTINGS->value),
                'cases' => $data['cases'] ?? [],
                'categories' => $data['categories'] ?? [],
                'settings' => $data['settings'] ?? ['enabled' => true, 'auto_hide_threshold' => 3],
                'resolution_actions' => [
                    ['value' => 'remove_target', 'label' => $this->translator->get(ReportLang::ADMIN_ACTION_REMOVE_TARGET->value, [], $locale, ReportProvider::VENDOR_NAMESPACE)],
                    ['value' => 'hold_target', 'label' => $this->translator->get(ReportLang::ADMIN_ACTION_HOLD_TARGET->value, [], $locale, ReportProvider::VENDOR_NAMESPACE)],
                    ['value' => 'resolve', 'label' => $this->translator->get(ReportLang::ADMIN_ACTION_RESOLVE->value, [], $locale, ReportProvider::VENDOR_NAMESPACE)],
                    ['value' => 'dismiss', 'label' => $this->translator->get(ReportLang::ADMIN_ACTION_DISMISS->value, [], $locale, ReportProvider::VENDOR_NAMESPACE)],
                ],
                'status_labels' => [
                    ReportCaseStatus::OPEN->value => $this->translator->get(ReportLang::STATUS_OPEN->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
                    ReportCaseStatus::RESOLVED->value => $this->translator->get(ReportLang::STATUS_RESOLVED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
                    ReportCaseStatus::DISMISSED->value => $this->translator->get(ReportLang::STATUS_DISMISSED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
                ],
            ],
        );
    }

    public function resolve(ResolveReportCaseRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $result = $this->service->resolveCase($request, null, $this->clientIp($httpRequest));
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ReportProvider::VENDOR_NAMESPACE, 'action' => ReportRoute::ADMIN_RESOLVE->value, 'case_id' => $request->case_id],
            $this->clientIp($httpRequest),
        );

        $dto = new ReportActionResponse(
            action: ReportRoute::ADMIN_RESOLVE->value,
            message: $this->translator->get(ReportLang::MSG_CASE_UPDATED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
            payload: $result,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function storeCategory(StoreReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $created = $this->service->storeCategory($request, $locale);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ReportProvider::VENDOR_NAMESPACE, 'action' => ReportRoute::ADMIN_CATEGORY_STORE->value, 'slug' => $created['slug'] ?? ''],
            $this->clientIp($httpRequest),
        );

        $dto = new ReportActionResponse(
            action: ReportRoute::ADMIN_CATEGORY_STORE->value,
            message: $this->translator->get(ReportLang::MSG_CATEGORY_CREATED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
            payload: $created,
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function toggleCategory(ToggleReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->service->toggleCategory($request, $locale);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ReportProvider::VENDOR_NAMESPACE, 'action' => ReportRoute::ADMIN_CATEGORY_TOGGLE->value, 'category_id' => $request->category_id],
            $this->clientIp($httpRequest),
        );

        $dto = new ReportActionResponse(
            action: ReportRoute::ADMIN_CATEGORY_TOGGLE->value,
            message: $this->translator->get(ReportLang::MSG_CATEGORY_UPDATED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
            payload: $updated,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function deleteCategory(DeleteReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteCategory($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ReportProvider::VENDOR_NAMESPACE, 'action' => ReportRoute::ADMIN_CATEGORY_DELETE->value, 'category_id' => $request->category_id],
            $this->clientIp($httpRequest),
        );

        $dto = new ReportActionResponse(
            action: ReportRoute::ADMIN_CATEGORY_DELETE->value,
            message: $this->translator->get(ReportLang::MSG_CATEGORY_DELETED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
            payload: ['category_id' => $request->category_id],
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function updateSettings(UpdateReportSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $settings = $this->service->updateSettings($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            null,
            ['extension' => ReportProvider::VENDOR_NAMESPACE, 'action' => ReportRoute::ADMIN_SETTINGS->value],
            $this->clientIp($httpRequest),
        );

        $dto = new ReportActionResponse(
            action: ReportRoute::ADMIN_SETTINGS->value,
            message: $this->translator->get(ReportLang::MSG_SETTINGS_SAVED->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
            payload: $settings,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
