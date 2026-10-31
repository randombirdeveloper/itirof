<?php

declare(strict_types=1);

namespace Extensions\Confession\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SeoInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Exceptions\NotFoundException;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Enums\FaqGroup;
use Extensions\Confession\Services\ConfessionSeoService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\ReactionService;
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
    public const string BOOKMARKS_VIEW = 'pages/bookmarks.twig';

    public function __construct(
        private ConfessionService $confessions,
        private SettingService $settings,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private ?SeoInterface $seo = null,
        private ?ConfessionSeoService $seoService = null,
        private ?ReactionService $reactions = null,
    ) {}

    public function home(?ServerRequestInterface $request = null): ResponseInterface
    {
        $query = $request?->getQueryParams() ?? [];
        $page = isset($query['page']) && is_numeric($query['page']) ? max(1, (int) $query['page']) : 1;
        $category = isset($query['category']) && is_string($query['category'])
            ? (preg_replace('/[^a-z0-9-]/', '', strtolower(trim($query['category']))) ?: 'all')
            : 'all';
        $sort = isset($query['sort']) && is_string($query['sort'])
            ? (preg_replace('/[^a-z]/', '', strtolower(trim($query['sort']))) ?: 'latest')
            : 'latest';
        $rawSearch = isset($query['tag']) && is_string($query['tag'])
            ? $query['tag']
            : (isset($query['q']) && is_string($query['q']) ? $query['q'] : '');
        $tag = trim((string) preg_replace('/[^\p{L}\p{N}\s#_-]/u', '', trim($rawSearch)), "# \t\n\r\0\x0B");

        $title = $this->translator->get(ConfessionLang::PAGE_HOME_TITLE->value);
        $settings = $this->settings->all();
        $siteDesc = is_string($settings['site.description'] ?? null) ? $settings['site.description'] : 'Campus confessions and stories';
        $homeUrl = $this->url(ConfessionRoute::HOME->value);

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription($siteDesc)
                ->setCanonical($homeUrl)
                ->setOpenGraph('website', null, null, $this->translator->locale()->value)
                ->setTwitterCard('summary_large_image');
        }

        return $this->view->renderResponse(
            self::HOME_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::HOME->value), [
                'feed_page' => $page,
                'feed_category' => $category,
                'feed_tag' => $tag,
                'feed_sort' => $sort,
                'current_page' => 'home',
            ]),
        );
    }

    public function submit(): ResponseInterface
    {
        $title = $this->translator->get(ConfessionLang::PAGE_SUBMIT_TITLE->value);
        $submitUrl = $this->url(ConfessionRoute::SUBMIT->value);

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription('Submit your anonymous confession')
                ->setCanonical($submitUrl)
                ->setRobots('noindex, nofollow');
        }

        return $this->view->renderResponse(
            self::SUBMIT_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::SUBMIT->value), [
                'current_page' => 'submit',
            ]),
        );
    }

    public function detail(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getAttribute('route_params');
        $slug = is_array($params) && is_string($params['slug'] ?? null) ? $params['slug'] : '';
        $query = $request->getQueryParams();
        $commentSort = isset($query['comment_sort']) && is_string($query['comment_sort'])
            ? (preg_replace('/[^a-z]/', '', strtolower(trim($query['comment_sort']))) ?: 'oldest')
            : 'oldest';
        $confession = $this->confessions->findDetailBySlug($slug, incrementView: true);
        if ($confession === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND, ['confession' => ConfessionLang::ERROR_NOT_FOUND->value]);
        }

        $title = is_string($confession['title'] ?? null) && $confession['title'] !== ''
            ? $confession['title']
            : $this->translator->get(ConfessionLang::PAGE_DETAIL_TITLE->value);
        $excerpt = is_string($confession['content'] ?? null) ? mb_substr(strip_tags($confession['content']), 0, 160) : '';
        $detailUrl = $this->url(ConfessionRoute::DETAIL->value, ['slug' => $slug]);

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription($excerpt)
                ->setCanonical($detailUrl)
                ->setOpenGraph('article', null, null, $this->translator->locale()->value)
                ->setTwitterCard('summary_large_image');

            if ($this->seoService !== null) {
                $this->seo->addSchemaGraph($this->seoService->buildDiscussionForumPosting($confession, $detailUrl));
                $crumbs = [
                    'Home' => $this->url(ConfessionRoute::HOME->value),
                    'Confessions' => $this->url(ConfessionRoute::HOME->value),
                    $title => $detailUrl,
                ];
                $this->seo->addSchemaGraph($this->seoService->buildBreadcrumbList($crumbs));
            }
        }

        return $this->view->renderResponse(
            self::DETAIL_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::DETAIL->value, ['slug' => $slug]), [
                'confession' => $confession,
                'slug' => $slug,
                'comment_sort' => $commentSort,
                'current_page' => 'detail',
            ]),
        );
    }

    public function bookmarks(?ServerRequestInterface $request = null): ResponseInterface
    {
        $title = $this->translator->get(ConfessionLang::PAGE_BOOKMARKS_TITLE->value);
        $bookmarksUrl = $this->url(ConfessionRoute::BOOKMARKS->value);
        $seed = $this->clientIp($request) ?? '127.0.0.1';
        $items = $this->reactions !== null
            ? $this->reactions->getBookmarkedConfessions($seed, $this->translator->locale())
            : [];

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription('Saved campus confessions')
                ->setCanonical($bookmarksUrl)
                ->setRobots('noindex, nofollow');
        }

        return $this->view->renderResponse(
            self::BOOKMARKS_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::BOOKMARKS->value), [
                'bookmarked_items' => $items,
                'current_page' => 'bookmarks',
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

        $title = $this->translator->get(ConfessionLang::PAGE_APPEAL_TITLE->value);
        $appealUrl = $this->url(ConfessionRoute::APPEAL->value);

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription('Confession moderation appeal and status check')
                ->setCanonical($appealUrl)
                ->setRobots('noindex, follow');
            if ($this->seoService !== null) {
                $this->seo->addSchemaGraph($this->seoService->buildFaqSchema(FaqGroup::APPEAL, $this->translator->locale()));
            }
        }

        return $this->view->renderResponse(
            self::APPEAL_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::APPEAL->value), [
                'tracking_code' => $trackingCode,
                'prefill_ref' => $prefillRef,
                'current_page' => 'appeal',
            ]),
        );
    }

    public function kvkk(): ResponseInterface
    {
        $title = $this->translator->get(ConfessionLang::PAGE_KVKK_TITLE->value);
        $kvkkUrl = $this->url(ConfessionRoute::KVKK->value);

        if ($this->seo !== null) {
            $this->seo->setTitle($title)
                ->setDescription('Privacy policy, legal notices and KVKK compliance')
                ->setCanonical($kvkkUrl);
            if ($this->seoService !== null) {
                $this->seo->addSchemaGraph($this->seoService->buildFaqSchema(FaqGroup::KVKK, $this->translator->locale()));
            }
        }

        return $this->view->renderResponse(
            self::KVKK_VIEW,
            array_merge($this->sharedViewData($title, ConfessionRoute::KVKK->value), [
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
            'bookmarks_url' => $this->url(ConfessionRoute::BOOKMARKS->value),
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

    private function clientIp(?ServerRequestInterface $request): ?string
    {
        if ($request === null) {
            return null;
        }
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
