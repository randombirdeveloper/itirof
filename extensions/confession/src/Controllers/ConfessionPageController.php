<?php

declare(strict_types=1);

namespace Extensions\Confession\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\SettingService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ConfessionPageController
{
    public const string HOME_VIEW = 'pages/home.twig';
    public const string SUBMIT_VIEW = 'pages/submit.twig';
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

    public function home(?ServerRequestInterface $request = null): ResponseInterface
    {
        $query = $request?->getQueryParams() ?? [];
        $page = isset($query['page']) && is_numeric($query['page']) ? max(1, (int) $query['page']) : 1;
        $category = isset($query['category']) && is_string($query['category'])
            ? (preg_replace('/[^a-z0-9-]/', '', strtolower(trim($query['category']))) ?: 'all')
            : 'all';
        $rawSearch = isset($query['tag']) && is_string($query['tag'])
            ? $query['tag']
            : (isset($query['q']) && is_string($query['q']) ? $query['q'] : '');
        $tag = trim((string) preg_replace('/[^\p{L}\p{N}\s#_-]/u', '', trim($rawSearch)), "# \t\n\r\0\x0B");

        return $this->view->renderResponse(
            self::HOME_VIEW,
            array_merge($this->sharedViewData($this->translator->get(ConfessionLang::PAGE_HOME_TITLE->value), ConfessionRoute::HOME->value), [
                'feed_page' => $page,
                'feed_category' => $category,
                'feed_tag' => $tag,
                'current_page' => 'home',
            ]),
        );
    }

    public function submit(): ResponseInterface
    {
        return $this->view->renderResponse(
            self::SUBMIT_VIEW,
            array_merge($this->sharedViewData($this->translator->get(ConfessionLang::PAGE_SUBMIT_TITLE->value), ConfessionRoute::SUBMIT->value), [
                'current_page' => 'submit',
            ]),
        );
    }

    public function detail(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getAttribute('route_params');
        $slug = is_array($params) && is_string($params['slug'] ?? null) ? $params['slug'] : '';
        $confession = $this->confessions->findDetailBySlug($slug, incrementView: true);
        if ($confession === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['confession' => ConfessionLang::ERROR_NOT_FOUND->value]);
        }

        $title = is_string($confession['title'] ?? null) && $confession['title'] !== ''
            ? $confession['title']
            : $this->translator->get(ConfessionLang::PAGE_DETAIL_TITLE->value);

        return $this->view->renderResponse(
            self::DETAIL_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::DETAIL->value, ['slug' => $slug]), [
                'confession' => $confession,
                'slug' => $slug,
                'current_page' => 'detail',
            ]),
        );
    }

    public function appeal(?ServerRequestInterface $request = null): ResponseInterface
    {
        $query = $request?->getQueryParams() ?? [];
        $rawCode = isset($query['tracking_code']) && is_string($query['tracking_code']) ? $query['tracking_code'] : '';
        $trackingCode = preg_replace('/[^A-Z0-9-]/', '', strtoupper(trim($rawCode))) ?: '';
        $rawRef = isset($query['ref']) && is_string($query['ref']) ? $query['ref'] : '';
        $prefillRef = preg_replace('/[^#A-Za-z0-9_-]/', '', trim($rawRef)) ?: '';
        if ($prefillRef !== '' && !str_starts_with($prefillRef, '#')) {
            $prefillRef = '#' . $prefillRef;
        }

        return $this->view->renderResponse(
            self::APPEAL_VIEW,
            array_merge($this->sharedViewData($this->translator->get(ConfessionLang::PAGE_APPEAL_TITLE->value), ConfessionRoute::APPEAL->value), [
                'tracking_code' => $trackingCode,
                'prefill_ref' => $prefillRef,
                'current_page' => 'appeal',
            ]),
        );
    }

    public function kvkk(): ResponseInterface
    {
        return $this->view->renderResponse(
            self::KVKK_VIEW,
            array_merge($this->sharedViewData($this->translator->get(ConfessionLang::PAGE_KVKK_TITLE->value), ConfessionRoute::KVKK->value), [
                'current_page' => 'kvkk',
            ]),
        );
    }

    private function sharedViewData(string $pageTitle, string $routeName = ConfessionRoute::HOME->value, array $routeParams = []): array
    {
        $settings = $this->settings->all();
        $isEn = $this->translator->locale()->value === 'en';
        $homeUrl = $this->url(ConfessionRoute::HOME->value);
        $submitUrl = $this->url(ConfessionRoute::SUBMIT->value);
        $settings['site.cta_href'] ??= $submitUrl !== '' ? $submitUrl : '#confession-composer';
        $settings['site.cta_label'] ??= $isEn ? 'Write Confession' : 'İtiraf Yaz';
        $settings['site.showcase_href'] ??= ($routeName === ConfessionRoute::HOME->value ? '' : $homeUrl) . '#story-stage';
        $altLocale = $isEn ? Locale::TR : Locale::EN;
        $switchUrl = $this->router !== null && isset($this->router->routes()[$routeName])
            ? $this->router->url($routeName, $routeParams, $altLocale)
            : ($isEn ? '/tr/itiraflar' : '/en/confessions');

        return [
            'page_title' => $pageTitle,
            'settings' => $settings,
            'trending_tags' => $this->confessions->getTrendingTags(6),
            'home_url' => $homeUrl,
            'search_action_url' => $homeUrl . '#confession-feed',
            'submit_url' => $submitUrl,
            'reaction_url' => $this->url(ConfessionRoute::ACTION_REACT->value),
            'switch_locale_url' => $switchUrl,
            'switch_locale_label' => $isEn ? 'TR' : 'EN',
        ];
    }

    private function url(string $routeName, array $params = []): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, $params, $this->translator->locale());
    }
}
