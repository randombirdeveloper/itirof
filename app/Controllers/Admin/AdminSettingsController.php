<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Contracts\ThemePreferenceServiceInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\Admin\UpdateSiteSettingsRequest;
use App\Enums\AdminPageName;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\RouteName;
use App\Enums\ViewName;
use App\Http\JsonResponder;
use App\Http\Routing\Router;
use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class AdminSettingsController
{
    public function __construct(
        private SiteSettingServiceInterface $siteSettings,
        private ThemePreferenceServiceInterface $themePreferences,
        private ViewRendererInterface $view,
        private JsonResponder $responder = new JsonResponder(),
        private RouterInterface $router = new Router(),
        private TranslatorInterface $translator = new Translator(),
        private ?SessionInterface $session = null,
    ) {}

    public function index(): ResponseInterface
    {
        $settings = $this->siteSettings->all();
        $themeDefaults = $this->themePreferences->defaults();
        $themeOptions = $this->themePreferences->optionsForAdmin();

        $data = [
            'page_name' => AdminPageName::SETTINGS->value,
            'page_title' => $this->translator->get(AdminPageName::SETTINGS->label()),
            'page_subtitle' => $this->translator->get('theme.admin.settings_subtitle'),
            'page_icon' => AdminPageName::SETTINGS->icon()->value,
            'settings' => $settings,
            'theme_defaults' => $themeDefaults,
            'theme_options' => $themeOptions,
            'locale_options' => [
                'tr' => 'Türkçe [TR]',
                'en' => 'English [EN]',
            ],
            'multilingual_system_options' => [
                '1' => $this->translator->get('theme.admin.multilingual_system_enabled'),
                '0' => $this->translator->get('theme.admin.multilingual_system_disabled'),
            ],
            'multilingual_content_options' => [
                '1' => $this->translator->get('theme.admin.multilingual_enabled'),
                '0' => $this->translator->get('theme.admin.multilingual_disabled'),
            ],
            'demo_options' => [
                '0' => $this->translator->get('theme.admin.demo_mode_disabled'),
                '1' => $this->translator->get('theme.admin.demo_mode_enabled'),
            ],
        ];

        return $this->view->renderResponse(ViewName::ADMIN_SETTINGS, $data);
    }

    public function update(UpdateSiteSettingsRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $clientIp = $this->resolveClientIp($httpRequest);
        $dto = $this->siteSettings->updateSettings($request, $clientIp);
        $this->session?->flash('success', $this->translator->get(LangKey::MSG_SETTINGS_SAVED));
        $target = $this->router->url(RouteName::ADMIN_SETTINGS);

        return $this->responder->respondOrRedirect($httpRequest, $dto, HttpStatus::OK, $target, $this->session);
    }

    private function resolveClientIp(ServerRequestInterface $httpRequest): ?string
    {
        $attr = $httpRequest->getAttribute('client_ip');
        $server = $httpRequest->getServerParams();

        return is_string($attr) && $attr !== '' ? $attr : (is_string($server['REMOTE_ADDR'] ?? null) ? $server['REMOTE_ADDR'] : null);
    }
}
