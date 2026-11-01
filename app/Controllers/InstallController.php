<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\InstallPlatformRequest;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use App\Enums\RouteParam;
use App\Enums\ViewKey;
use App\Enums\ViewName;
use App\Exceptions\AuthorizationException;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Services\InstallService;
use App\View\TwigRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class InstallController
{
    public function __construct(
        private InstallService $installService = new InstallService(),
        private ViewRendererInterface $view = new TwigRenderer(),
        private JsonResponder $responder = new JsonResponder(),
        private RouterInterface $router = new Router(),
        private TranslatorInterface $translator = new Translator(),
        private ?SessionInterface $session = null,
        private ?AuthServiceInterface $auth = null,
        private ?AuthorizerInterface $authorizer = null,
    ) {}

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        if ($this->installService->isInstalled() && !$this->canAccessInstalledWizard()) {
            throw new AuthorizationException(LangKey::ERROR_INSTALL_LOCKED);
        }

        $locale = $this->resolveLocale($request);
        $altLocale = $locale === Locale::TR ? Locale::EN : Locale::TR;
        $data = $this->installService->wizardViewData($locale);
        $data[ViewKey::LOCALE->value] = $locale->value;
        $data['switch_locale_url'] = $this->router->url(RouteName::INSTALL, [], $altLocale);
        $data['home_url'] = $this->router->url(RouteName::HOME, [], $locale);
        $data['install_action_url'] = $this->router->url(RouteName::INSTALL_RUN, [], $locale);

        return $this->view->renderResponse(ViewName::INSTALL, $data);
    }

    public function run(InstallPlatformRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        if ($this->installService->isInstalled() && !$this->canAccessInstalledWizard()) {
            throw new AuthorizationException(LangKey::ERROR_INSTALL_LOCKED);
        }

        $locale = $this->resolveLocale($httpRequest);
        $dto = $this->installService->executeInstall($request, $this->resolveClientIp($httpRequest));
        $target = $this->router->url(RouteName::INSTALL, [], $locale);
        $flash = $this->translator->get(LangKey::INSTALL_COMPLETED, [], $locale);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session, $flash);
    }

    private function canAccessInstalledWizard(): bool
    {
        $actorId = $this->auth?->currentUser()?->id();

        return $actorId !== null && $this->authorizer !== null && $this->authorizer->can($actorId, PermissionKey::EXTENSION_MANAGE);
    }

    private function resolveLocale(ServerRequestInterface $request): Locale
    {
        $rawLocale = $request->getAttribute(RouteParam::LOCALE->value);

        return is_string($rawLocale) ? (Locale::tryFrom($rawLocale) ?? Locale::TR) : Locale::TR;
    }

    private function resolveClientIp(ServerRequestInterface $httpRequest): ?string
    {
        $attr = $httpRequest->getAttribute('client_ip');
        $server = $httpRequest->getServerParams();

        return is_string($attr) && $attr !== '' ? $attr : (is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : null);
    }
}
