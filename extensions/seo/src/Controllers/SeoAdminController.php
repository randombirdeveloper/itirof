<?php

declare(strict_types=1);

namespace Extensions\Seo\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Seo\DTO\DeleteSeoEntityRequest;
use Extensions\Seo\DTO\SeoActionResponse;
use Extensions\Seo\Entities\SeoMetaRule;
use Extensions\Seo\Entities\SeoRedirect;
use Extensions\Seo\Enums\SeoColumn;
use Extensions\Seo\Enums\SeoLang;
use Extensions\Seo\Enums\SeoRoute;
use Extensions\Seo\Enums\SeoSettingKey;
use Extensions\Seo\Repositories\SeoMetaRuleRepository;
use Extensions\Seo\Repositories\SeoRedirectRepository;
use Extensions\Seo\Repositories\SeoSettingRepository;
use Extensions\Seo\SeoProvider;
use Extensions\Seo\Services\SitemapService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SeoAdminController
{
    public const string ADMIN_VIEW = 'admin/seo.twig';

    public function __construct(
        private SeoSettingRepository $settingRepo,
        private SeoMetaRuleRepository $metaRuleRepo,
        private SeoRedirectRepository $redirectRepo,
        private SitemapService $sitemapService,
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
        $rules = $this->metaRuleRepo->findAll();
        $redirects = $this->redirectRepo->findAll();

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => SeoRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(SeoLang::ADMIN_TITLE->value, [], $locale, SeoProvider::VENDOR_NAMESPACE),
                'page_icon' => SeoRoute::ADMIN_INDEX->icon(),
                'rules' => $rules,
                'redirects' => $redirects,
                'settings' => $settings,
                'locale' => $locale->value,
            ],
        );
    }

    public function storeRule(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $body = is_array($httpRequest->getParsedBody()) ? $httpRequest->getParsedBody() : [];
        $pattern = $this->stringBody($body, 'path_pattern') ?? '';

        if ($pattern !== '') {
            $rule = new SeoMetaRule([
                SeoColumn::PATH_PATTERN->value => '/' . ltrim($pattern, '/'),
                SeoColumn::TITLE->value => $this->stringBody($body, 'title'),
                SeoColumn::DESCRIPTION->value => $this->stringBody($body, 'description'),
                SeoColumn::KEYWORDS->value => $this->stringBody($body, 'keywords'),
                SeoColumn::ROBOTS->value => $this->stringBody($body, 'robots'),
                SeoColumn::OG_IMAGE->value => $this->stringBody($body, 'og_image'),
                SeoColumn::IS_ACTIVE->value => !empty($body['is_active']),
            ]);
            $rule->save();
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.rule_add', 'pattern' => $pattern]);
        }

        $msg = $this->translator->get(SeoLang::RULE_ADDED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'storeRule', $msg);
    }

    public function deleteRule(DeleteSeoEntityRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $rule = $this->metaRuleRepo->find($request->id);
        if ($rule instanceof SeoMetaRule) {
            $rule->delete();
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.rule_delete', 'id' => $request->id]);
        }

        $msg = $this->translator->get(SeoLang::RULE_DELETED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'deleteRule', $msg);
    }

    public function storeRedirect(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $body = is_array($httpRequest->getParsedBody()) ? $httpRequest->getParsedBody() : [];
        $src = $this->stringBody($body, 'source_path') ?? '';
        $target = $this->stringBody($body, 'target_url') ?? '';
        $rawStatus = $body['status_code'] ?? null;
        $status = is_numeric($rawStatus) ? (int) $rawStatus : 301;

        if ($src !== '' && $target !== '') {
            $redirect = new SeoRedirect([
                SeoColumn::SOURCE_PATH->value => '/' . ltrim($src, '/'),
                SeoColumn::TARGET_URL->value => $target,
                SeoColumn::STATUS_CODE->value => $status,
                SeoColumn::IS_ACTIVE->value => !empty($body['is_active']),
            ]);
            $redirect->save();
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.redirect_add', 'source' => $src]);
        }

        $msg = $this->translator->get(SeoLang::REDIRECT_ADDED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'storeRedirect', $msg);
    }

    public function deleteRedirect(DeleteSeoEntityRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $redirect = $this->redirectRepo->find($request->id);
        if ($redirect instanceof SeoRedirect) {
            $redirect->delete();
            $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.redirect_delete', 'id' => $request->id]);
        }

        $msg = $this->translator->get(SeoLang::REDIRECT_DELETED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'deleteRedirect', $msg);
    }

    public function updateSettings(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $body = is_array($httpRequest->getParsedBody()) ? $httpRequest->getParsedBody() : [];
        foreach ([
            SeoSettingKey::TITLE_TEMPLATE->value,
            SeoSettingKey::DEFAULT_DESCRIPTION->value,
            SeoSettingKey::DEFAULT_KEYWORDS->value,
            SeoSettingKey::DEFAULT_OG_IMAGE->value,
            SeoSettingKey::ROBOTS_TXT->value,
            SeoSettingKey::SITEMAP_CACHE_TTL->value,
        ] as $k) {
            $val = $body[$k] ?? null;
            if (is_string($val)) {
                $this->settingRepo->upsert($k, $val);
            }
        }
        $this->sitemapService->clearCache();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'seo.settings_update']);

        $msg = $this->translator->get(SeoLang::SETTINGS_SAVED->value, [], null, SeoProvider::VENDOR_NAMESPACE);

        return $this->respondRedirect($httpRequest, 'updateSettings', $msg);
    }

    private function stringBody(array $body, string $key): ?string
    {
        $val = $body[$key] ?? null;
        if (!is_string($val)) {
            return null;
        }
        $trimmed = trim($val);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function respondRedirect(ServerRequestInterface $request, string $action, string $message): ResponseInterface
    {
        $target = $this->router?->url(SeoRoute::ADMIN_INDEX->value) ?? '/en/admin/seo';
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

    private function actorId(ServerRequestInterface $request): int
    {
        $attr = $request->getAttribute('user_id');

        return is_numeric($attr) ? (int) $attr : 0;
    }
}
