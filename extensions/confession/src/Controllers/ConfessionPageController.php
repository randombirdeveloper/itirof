<?php

declare(strict_types=1);

namespace Extensions\Confession\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\SettingService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final readonly class ConfessionPageController
{
    public const string HOME_VIEW = 'pages/home.twig';
    public const string DETAIL_VIEW = 'pages/detail.twig';
    public const string APPEAL_VIEW = 'pages/appeal.twig';
    public const string KVKK_VIEW = 'pages/kvkk.twig';

    public function __construct(
        private ConfessionService $confessions,
        private SettingService $settings,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
    ) {}

    public function home(): ResponseInterface
    {
        return $this->view->renderResponse(
            self::HOME_VIEW,
            $this->sharedViewData($this->translator->get(ConfessionLang::PAGE_HOME_TITLE->value)),
        );
    }

    public function detail(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getAttribute('route_params');
        $slug = is_array($params) && is_string($params['slug'] ?? null) ? $params['slug'] : '';
        $confession = $this->confessions->findDetailBySlug($slug);
        if ($confession === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['confession' => ConfessionLang::ERROR_NOT_FOUND->value]);
        }

        $title = is_string($confession['title'] ?? null) && $confession['title'] !== ''
            ? $confession['title']
            : $this->translator->get(ConfessionLang::PAGE_DETAIL_TITLE->value);

        return $this->view->renderResponse(
            self::DETAIL_VIEW,
            array_merge($this->sharedViewData($title), [
                'confession' => $confession,
                'slug' => $slug,
            ]),
        );
    }

    public function appeal(): ResponseInterface
    {
        return $this->view->renderResponse(
            self::APPEAL_VIEW,
            $this->sharedViewData($this->translator->get(ConfessionLang::PAGE_APPEAL_TITLE->value)),
        );
    }

    public function kvkk(): ResponseInterface
    {
        return $this->view->renderResponse(
            self::KVKK_VIEW,
            $this->sharedViewData($this->translator->get(ConfessionLang::PAGE_KVKK_TITLE->value)),
        );
    }

    private function sharedViewData(string $pageTitle): array
    {
        return [
            'page_title' => $pageTitle,
            'settings' => $this->settings->all(),
            'home_url' => $this->url(ConfessionRoute::HOME->value),
            'reaction_url' => $this->url(ConfessionRoute::ACTION_REACT->value),
        ];
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null) {
            return '';
        }

        try {
            return $this->router->url($routeName, $params);
        } catch (Throwable) {
            return '';
        }
    }
}
