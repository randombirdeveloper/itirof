<?php

declare(strict_types=1);

namespace Extensions\Seo\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Seo\DTO\DeleteSeoEntityRequest;
use Extensions\Seo\DTO\Request\StoreSeoMetaRuleRequest;
use Extensions\Seo\DTO\Request\StoreSeoRedirectRequest;
use Extensions\Seo\DTO\Request\UpdateSeoMetaRuleRequest;
use Extensions\Seo\DTO\Request\UpdateSeoRedirectRequest;
use Extensions\Seo\DTO\Request\UpdateSeoSettingsRequest;
use Extensions\Seo\DTO\SeoActionResponse;
use Extensions\Seo\Enums\SeoLang;
use Extensions\Seo\Enums\SeoRoute;
use Extensions\Seo\SeoProvider;
use Extensions\Seo\Services\SitemapService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SeoAdminController
{
    public const string ADMIN_VIEW = 'admin/seo.twig';

    public function __construct(
        private SitemapService $sitemapService,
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
        $snapshot = $this->sitemapService->getAdminSnapshot();

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => SeoRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(SeoLang::ADMIN_TITLE->value, [], $locale, SeoProvider::VENDOR_NAMESPACE),
                'page_icon' => SeoRoute::ADMIN_INDEX->icon(),
                'rules' => $snapshot['rules'],
                'redirects' => $snapshot['redirects'],
                'settings' => $snapshot['settings'],
                'locale' => $locale->value,
            ],
        );
    }

    public function storeRule(ServerRequestInterface $httpRequest, ?StoreSeoMetaRuleRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(StoreSeoMetaRuleRequest::class, $httpRequest);
        if ($dto instanceof StoreSeoMetaRuleRequest && $this->sitemapService->storeRule($dto) !== null) {
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.rule_add', 'pattern' => $dto->path_pattern]);
        }

        $msg = $this->translator->get(SeoLang::RULE_ADDED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'storeRule', $msg);
    }

    public function updateRule(ServerRequestInterface $httpRequest, ?UpdateSeoMetaRuleRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(UpdateSeoMetaRuleRequest::class, $httpRequest);
        if ($dto instanceof UpdateSeoMetaRuleRequest && $this->sitemapService->updateRule($dto) !== null) {
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.rule_update', 'id' => $dto->id]);
        }

        $msg = $this->translator->get(SeoLang::RULE_UPDATED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'updateRule', $msg);
    }

    public function deleteRule(ServerRequestInterface $httpRequest, ?DeleteSeoEntityRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(DeleteSeoEntityRequest::class, $httpRequest);
        if ($dto instanceof DeleteSeoEntityRequest && $this->sitemapService->deleteRule($dto->id)) {
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.rule_delete', 'id' => $dto->id]);
        }

        $msg = $this->translator->get(SeoLang::RULE_DELETED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'deleteRule', $msg);
    }

    public function storeRedirect(ServerRequestInterface $httpRequest, ?StoreSeoRedirectRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(StoreSeoRedirectRequest::class, $httpRequest);
        if ($dto instanceof StoreSeoRedirectRequest && $this->sitemapService->storeRedirect($dto) !== null) {
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.redirect_add', 'source' => $dto->source_path]);
        }

        $msg = $this->translator->get(SeoLang::REDIRECT_ADDED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'storeRedirect', $msg);
    }

    public function updateRedirect(ServerRequestInterface $httpRequest, ?UpdateSeoRedirectRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(UpdateSeoRedirectRequest::class, $httpRequest);
        if ($dto instanceof UpdateSeoRedirectRequest && $this->sitemapService->updateRedirect($dto) !== null) {
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.redirect_update', 'id' => $dto->id]);
        }

        $msg = $this->translator->get(SeoLang::REDIRECT_UPDATED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'updateRedirect', $msg);
    }

    public function deleteRedirect(ServerRequestInterface $httpRequest, ?DeleteSeoEntityRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(DeleteSeoEntityRequest::class, $httpRequest);
        if ($dto instanceof DeleteSeoEntityRequest && $this->sitemapService->deleteRedirect($dto->id)) {
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.redirect_delete', 'id' => $dto->id]);
        }

        $msg = $this->translator->get(SeoLang::REDIRECT_DELETED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'deleteRedirect', $msg);
    }

    public function updateSettings(ServerRequestInterface $httpRequest, ?UpdateSeoSettingsRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(UpdateSeoSettingsRequest::class, $httpRequest);
        if ($dto instanceof UpdateSeoSettingsRequest) {
            $this->sitemapService->updateSettings($dto);
        }
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.settings_update']);

        $msg = $this->translator->get(SeoLang::SETTINGS_SAVED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'updateSettings', $msg);
    }

    private function respondRedirect(ServerRequestInterface $request, string $action, string $message): ResponseInterface
    {
        $target = $this->router?->url(SeoRoute::ADMIN_INDEX->value) ?? '/' . $this->translator->locale()->value;
        $dto = new SeoActionResponse($action, $message, true);

        return $this->responder->respondOrRedirect(
            $request,
            $dto,
            HttpStatus::OK,
            $target,
            $this->session,
            $message,
        );
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $attr = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');

        return is_numeric($attr) && (int) $attr > 0 ? (int) $attr : null;
    }
}
