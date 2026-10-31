<?php

declare(strict_types=1);

namespace Extensions\Aimoderation\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Aimoderation\AimoderationProvider;
use Extensions\Aimoderation\DTO\Request\OverrideAimoderationVerdictRequest;
use Extensions\Aimoderation\DTO\Request\TestAimoderationSampleRequest;
use Extensions\Aimoderation\DTO\Request\UpdateAimoderationSettingsRequest;
use Extensions\Aimoderation\DTO\Response\AimoderationActionResponse;
use Extensions\Aimoderation\Enums\AimoderationExecutionMode;
use Extensions\Aimoderation\Enums\AimoderationFailurePolicy;
use Extensions\Aimoderation\Enums\AimoderationLang;
use Extensions\Aimoderation\Enums\AimoderationRoute;
use Extensions\Aimoderation\Enums\AiProvider;
use Extensions\Aimoderation\Services\AimoderationService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AimoderationAdminController
{
    public const string ADMIN_VIEW = 'pages/aimoderation-admin.twig';

    public function __construct(
        private AimoderationService $service,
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
        $data = $this->service->listForAdmin();

        $providers = array_map(fn(AiProvider $p): array => [
            'value' => $p->value,
            'label' => $this->translator->get($p->label(), [], $locale, AimoderationProvider::VENDOR_NAMESPACE),
        ], AiProvider::cases());

        $fallbackOptions = array_merge([
            ['value' => '', 'label' => $this->translator->get(AimoderationLang::ADMIN_NONE->value, [], $locale, AimoderationProvider::VENDOR_NAMESPACE)],
        ], $providers);

        $policies = array_map(fn(AimoderationFailurePolicy $fp): array => [
            'value' => $fp->value,
            'label' => $this->translator->get($fp->label(), [], $locale, AimoderationProvider::VENDOR_NAMESPACE),
        ], AimoderationFailurePolicy::cases());

        $executionModes = array_map(fn(AimoderationExecutionMode $em): array => [
            'value' => $em->value,
            'label' => $this->translator->get($em->label(), [], $locale, AimoderationProvider::VENDOR_NAMESPACE),
        ], AimoderationExecutionMode::cases());

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => AimoderationRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(AimoderationLang::ADMIN_TITLE->value, [], $locale, AimoderationProvider::VENDOR_NAMESPACE),
                'home_url' => $this->url(RouteName::HOME->value),
                'aimoderation_settings_url' => $this->url(AimoderationRoute::ADMIN_SETTINGS->value),
                'aimoderation_test_url' => $this->url(AimoderationRoute::ADMIN_TEST->value),
                'aimoderation_override_url' => $this->url(AimoderationRoute::ADMIN_OVERRIDE->value),
                'settings' => $data['settings'] ?? [],
                'key_statuses' => $data['key_statuses'] ?? [],
                'verdicts' => $data['verdicts'] ?? [],
                'today_requests' => $data['today_requests'] ?? 0,
                'providers' => $providers,
                'fallback_options' => $fallbackOptions,
                'policies' => $policies,
                'execution_modes' => $executionModes,
            ],
        );
    }

    public function updateSettings(UpdateAimoderationSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $settings = $this->service->updateSettings($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => AimoderationProvider::VENDOR_NAMESPACE, 'action' => AimoderationRoute::ADMIN_SETTINGS->value, 'provider' => $settings['primary_provider'] ?? ''],
            $this->clientIp($httpRequest),
        );

        $message = $this->translator->get(AimoderationLang::MSG_SETTINGS_SAVED->value, [], $locale, AimoderationProvider::VENDOR_NAMESPACE);
        $dto = new AimoderationActionResponse(
            action: AimoderationRoute::ADMIN_SETTINGS->value,
            message: $message,
            payload: $settings,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(AimoderationRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function testSample(TestAimoderationSampleRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $result = $this->service->testSample($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => AimoderationProvider::VENDOR_NAMESPACE, 'action' => AimoderationRoute::ADMIN_TEST->value],
            $this->clientIp($httpRequest),
        );

        $baseMsg = $this->translator->get(AimoderationLang::MSG_TEST_COMPLETED->value, [], $locale, AimoderationProvider::VENDOR_NAMESPACE);
        $decision = is_string($result['decision'] ?? null) ? $result['decision'] : 'pending';
        $score = is_int($result['max_score'] ?? null) ? $result['max_score'] : 0;
        $category = is_string($result['top_category'] ?? null) ? $result['top_category'] : 'none';
        $flashMsg = sprintf('%s (%s / %s: %d)', $baseMsg, strtoupper($decision), $category, $score);

        $dto = new AimoderationActionResponse(
            action: AimoderationRoute::ADMIN_TEST->value,
            message: $baseMsg,
            payload: $result,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(AimoderationRoute::ADMIN_INDEX->value),
            $this->session,
            $flashMsg,
        );
    }

    public function overrideVerdict(OverrideAimoderationVerdictRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->service->overrideVerdict($request->verdict_id, $request->decision) ?? [];
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => AimoderationProvider::VENDOR_NAMESPACE, 'action' => AimoderationRoute::ADMIN_OVERRIDE->value, 'verdict_id' => $request->verdict_id],
            $this->clientIp($httpRequest),
        );
        $message = $this->translator->get(AimoderationLang::MSG_SETTINGS_SAVED->value, [], $locale, AimoderationProvider::VENDOR_NAMESPACE);
        $dto = new AimoderationActionResponse(action: AimoderationRoute::ADMIN_OVERRIDE->value, message: $message, payload: $updated);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $this->url(AimoderationRoute::ADMIN_INDEX->value), $this->session, $message);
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
