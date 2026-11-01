<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Wordfilter\DTO\Request\DeleteWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\StoreWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\ToggleWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Request\UpdateWordfilterSettingsRequest;
use Extensions\Wordfilter\DTO\Request\UpdateWordfilterTermRequest;
use Extensions\Wordfilter\DTO\Response\WordfilterActionResponse;
use Extensions\Wordfilter\Enums\WordfilterAction;
use Extensions\Wordfilter\Enums\WordfilterLang;
use Extensions\Wordfilter\Enums\WordfilterMatchMode;
use Extensions\Wordfilter\Enums\WordfilterRoute;
use Extensions\Wordfilter\Services\WordfilterService;
use Extensions\Wordfilter\WordfilterProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class WordfilterAdminController
{
    public const string ADMIN_VIEW = 'pages/wordfilter-admin.twig';

    public function __construct(
        private WordfilterService $service,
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

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => WordfilterRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(WordfilterLang::ADMIN_TITLE->value, [], $locale, WordfilterProvider::VENDOR_NAMESPACE),
                'home_url' => $this->url(RouteName::HOME->value),
                'wordfilter_store_url' => $this->url(WordfilterRoute::ADMIN_STORE->value),
                'wordfilter_update_url' => $this->url(WordfilterRoute::ADMIN_UPDATE->value),
                'wordfilter_toggle_url' => $this->url(WordfilterRoute::ADMIN_TOGGLE->value),
                'wordfilter_delete_url' => $this->url(WordfilterRoute::ADMIN_DELETE->value),
                'wordfilter_settings_url' => $this->url(WordfilterRoute::ADMIN_SETTINGS->value),
                'terms' => $data['terms'] ?? [],
                'recent_hits' => $data['recent_hits'] ?? [],
                'total_hits' => $data['total_hits'] ?? 0,
                'settings' => $data['settings'] ?? ['enabled' => true, 'reveal_term' => true, 'action_mode' => 'reject'],
                'match_modes' => array_map(fn(WordfilterMatchMode $m): array => [
                    'value' => $m->value,
                    'label' => $this->translator->get($m->label(), [], $locale, WordfilterProvider::VENDOR_NAMESPACE),
                ], WordfilterMatchMode::cases()),
                'action_modes' => array_map(fn(WordfilterAction $a): array => [
                    'value' => $a->value,
                    'label' => $this->translator->get($a->label(), [], $locale, WordfilterProvider::VENDOR_NAMESPACE),
                ], WordfilterAction::cases()),
            ],
        );
    }

    public function store(StoreWordfilterTermRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $result = $this->service->storeTerms($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => WordfilterProvider::VENDOR_NAMESPACE, 'action' => WordfilterRoute::ADMIN_STORE->value, 'count' => $result['count'] ?? 0],
            $this->clientIp($httpRequest),
        );

        $message = $this->translator->get(WordfilterLang::MSG_CREATED->value, [], $locale, WordfilterProvider::VENDOR_NAMESPACE);
        $dto = new WordfilterActionResponse(
            action: WordfilterRoute::ADMIN_STORE->value,
            message: $message,
            payload: $result,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(WordfilterRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function update(UpdateWordfilterTermRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->service->updateTerm($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => WordfilterProvider::VENDOR_NAMESPACE, 'action' => WordfilterRoute::ADMIN_UPDATE->value, 'term_id' => $request->term_id],
            $this->clientIp($httpRequest),
        );

        $message = $this->translator->get(WordfilterLang::MSG_UPDATED->value, [], $locale, WordfilterProvider::VENDOR_NAMESPACE);
        $dto = new WordfilterActionResponse(
            action: WordfilterRoute::ADMIN_UPDATE->value,
            message: $message,
            payload: $updated,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(WordfilterRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function toggle(ToggleWordfilterTermRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $updated = $this->service->toggleTerm($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => WordfilterProvider::VENDOR_NAMESPACE, 'action' => WordfilterRoute::ADMIN_TOGGLE->value, 'term_id' => $request->term_id],
            $this->clientIp($httpRequest),
        );

        $message = $this->translator->get(WordfilterLang::MSG_UPDATED->value, [], $locale, WordfilterProvider::VENDOR_NAMESPACE);
        $dto = new WordfilterActionResponse(
            action: WordfilterRoute::ADMIN_TOGGLE->value,
            message: $message,
            payload: $updated,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(WordfilterRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function delete(DeleteWordfilterTermRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $this->service->deleteTerm($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => WordfilterProvider::VENDOR_NAMESPACE, 'action' => WordfilterRoute::ADMIN_DELETE->value, 'term_id' => $request->term_id],
            $this->clientIp($httpRequest),
        );

        $message = $this->translator->get(WordfilterLang::MSG_DELETED->value, [], $locale, WordfilterProvider::VENDOR_NAMESPACE);
        $dto = new WordfilterActionResponse(
            action: WordfilterRoute::ADMIN_DELETE->value,
            message: $message,
            payload: ['term_id' => $request->term_id],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(WordfilterRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function updateSettings(UpdateWordfilterSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $settings = $this->service->updateSettings($request);
        $this->audit?->record(
            SecurityEvent::EXTENSION_ACTION,
            $this->actorId($httpRequest),
            ['extension' => WordfilterProvider::VENDOR_NAMESPACE, 'action' => WordfilterRoute::ADMIN_SETTINGS->value],
            $this->clientIp($httpRequest),
        );

        $message = $this->translator->get(WordfilterLang::MSG_SETTINGS_SAVED->value, [], $locale, WordfilterProvider::VENDOR_NAMESPACE);
        $dto = new WordfilterActionResponse(
            action: WordfilterRoute::ADMIN_SETTINGS->value,
            message: $message,
            payload: $settings,
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(WordfilterRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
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
