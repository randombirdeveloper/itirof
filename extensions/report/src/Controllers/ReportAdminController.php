<?php

declare(strict_types=1);

namespace Extensions\Report\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Report\DTO\Request\DeleteReportCaseRequest;
use Extensions\Report\DTO\Request\DeleteReportCategoryRequest;
use Extensions\Report\DTO\Request\ResolveReportCaseRequest;
use Extensions\Report\DTO\Request\StoreReportCategoryRequest;
use Extensions\Report\DTO\Request\ToggleReportCategoryRequest;
use Extensions\Report\DTO\Request\UpdateReportCategoryRequest;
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
        private ?SessionInterface $session = null,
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
                'report_case_delete_url' => $this->url(ReportRoute::ADMIN_CASE_DELETE->value),
                'report_category_store_url' => $this->url(ReportRoute::ADMIN_CATEGORY_STORE->value),
                'report_category_update_url' => $this->url(ReportRoute::ADMIN_CATEGORY_UPDATE->value),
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
        $actorId = $this->actorId($httpRequest);
        $ip = $this->clientIp($httpRequest);
        $result = $this->service->resolveCase($request, $actorId, $ip);

        return $this->respond($httpRequest, ReportRoute::ADMIN_RESOLVE, ReportLang::MSG_CASE_UPDATED, $result, ['case_id' => $request->case_id]);
    }

    public function deleteCase(DeleteReportCaseRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->service->deleteCase($request);

        return $this->respond($httpRequest, ReportRoute::ADMIN_CASE_DELETE, ReportLang::MSG_CASE_DELETED, ['case_id' => $request->case_id], ['case_id' => $request->case_id]);
    }

    public function storeCategory(StoreReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $created = $this->service->storeCategory($request, $this->translator->locale());

        return $this->respond($httpRequest, ReportRoute::ADMIN_CATEGORY_STORE, ReportLang::MSG_CATEGORY_CREATED, $created, ['slug' => $created['slug'] ?? ''], HttpStatus::CREATED);
    }

    public function updateCategory(UpdateReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $updated = $this->service->updateCategory($request, $this->translator->locale());

        return $this->respond($httpRequest, ReportRoute::ADMIN_CATEGORY_UPDATE, ReportLang::MSG_CATEGORY_UPDATED, $updated, ['category_id' => $request->category_id]);
    }

    public function toggleCategory(ToggleReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $updated = $this->service->toggleCategory($request, $this->translator->locale());

        return $this->respond($httpRequest, ReportRoute::ADMIN_CATEGORY_TOGGLE, ReportLang::MSG_CATEGORY_UPDATED, $updated, ['category_id' => $request->category_id]);
    }

    public function deleteCategory(DeleteReportCategoryRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->service->deleteCategory($request);

        return $this->respond($httpRequest, ReportRoute::ADMIN_CATEGORY_DELETE, ReportLang::MSG_CATEGORY_DELETED, ['category_id' => $request->category_id], ['category_id' => $request->category_id]);
    }

    public function updateSettings(UpdateReportSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $settings = $this->service->updateSettings($request);

        return $this->respond($httpRequest, ReportRoute::ADMIN_SETTINGS, ReportLang::MSG_SETTINGS_SAVED, $settings);
    }

    private function respond(
        ServerRequestInterface $httpRequest,
        ReportRoute $route,
        ReportLang $msgKey,
        array $payload,
        array $auditMeta = [],
        HttpStatus $status = HttpStatus::OK,
    ): ResponseInterface {
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            array_merge(['extension' => ReportProvider::VENDOR_NAMESPACE, 'action' => $route->value], $auditMeta),
            $this->clientIp($httpRequest),
        );
        $message = $this->translator->get($msgKey->value, [], $this->translator->locale(), ReportProvider::VENDOR_NAMESPACE);
        $dto = new ReportActionResponse(action: $route->value, message: $message, payload: $payload);

        return $this->responder->respondOrRedirect($httpRequest, $dto, $status, $this->url(ReportRoute::ADMIN_INDEX->value), $this->session, $message);
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $id = $request->getAttribute('auth_user_id');

        return is_int($id) && $id > 0 ? $id : null;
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
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
