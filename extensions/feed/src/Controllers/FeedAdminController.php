<?php

declare(strict_types=1);

namespace Extensions\Feed\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Feed\DTO\FeedActionResponse;
use Extensions\Feed\DTO\FeedSettingsDto;
use Extensions\Feed\Enums\FeedIcon;
use Extensions\Feed\Enums\FeedLang;
use Extensions\Feed\Enums\FeedRoute;
use Extensions\Feed\Enums\FeedSettingKey;
use Extensions\Feed\FeedProvider;
use Extensions\Feed\Repositories\FeedSettingRepository;
use Extensions\Feed\Services\FeedService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FeedAdminController
{
    public const string ADMIN_VIEW = 'admin/feed.twig';

    public function __construct(
        private FeedSettingRepository $settingRepo,
        private FeedService $feedService,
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

        $dto = new FeedSettingsDto(
            rssEnabled: $this->settingRepo->bool($settings, FeedSettingKey::RSS_ENABLED->value, true),
            jsonFeedEnabled: $this->settingRepo->bool($settings, FeedSettingKey::JSON_FEED_ENABLED->value, true),
            ogImageEnabled: $this->settingRepo->bool($settings, FeedSettingKey::OG_IMAGE_ENABLED->value, true),
            feedLimit: $this->settingRepo->num($settings, FeedSettingKey::FEED_LIMIT->value, 50),
            feedCacheTtl: $this->settingRepo->num($settings, FeedSettingKey::FEED_CACHE_TTL->value, 300),
            feedTitle: $this->settingRepo->string($settings, FeedSettingKey::FEED_TITLE->value, 'Latest Confessions'),
            feedDescription: $this->settingRepo->string($settings, FeedSettingKey::FEED_DESCRIPTION->value, 'Community confessions and stories'),
        );

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            [
                'page_name' => FeedRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(FeedLang::TITLE->value, [], $locale, FeedProvider::VENDOR_NAMESPACE),
                'page_icon' => FeedIcon::FEED->value,
                'settings' => $dto->toArray(),
            ],
        );
    }

    public function update(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $body = is_array($httpRequest->getParsedBody()) ? $httpRequest->getParsedBody() : [];

        $this->settingRepo->upsert(
            FeedSettingKey::RSS_ENABLED->value,
            !empty($body[FeedSettingKey::RSS_ENABLED->value]) ? '1' : '0',
        );

        $this->settingRepo->upsert(
            FeedSettingKey::JSON_FEED_ENABLED->value,
            !empty($body[FeedSettingKey::JSON_FEED_ENABLED->value]) ? '1' : '0',
        );

        $this->settingRepo->upsert(
            FeedSettingKey::OG_IMAGE_ENABLED->value,
            !empty($body[FeedSettingKey::OG_IMAGE_ENABLED->value]) ? '1' : '0',
        );

        $limit = isset($body[FeedSettingKey::FEED_LIMIT->value]) && is_numeric($body[FeedSettingKey::FEED_LIMIT->value])
            ? (string) ((int) $body[FeedSettingKey::FEED_LIMIT->value])
            : '50';
        $this->settingRepo->upsert(FeedSettingKey::FEED_LIMIT->value, $limit);

        $ttl = isset($body[FeedSettingKey::FEED_CACHE_TTL->value]) && is_numeric($body[FeedSettingKey::FEED_CACHE_TTL->value])
            ? (string) ((int) $body[FeedSettingKey::FEED_CACHE_TTL->value])
            : '300';
        $this->settingRepo->upsert(FeedSettingKey::FEED_CACHE_TTL->value, $ttl);

        $title = isset($body[FeedSettingKey::FEED_TITLE->value]) && is_string($body[FeedSettingKey::FEED_TITLE->value])
            ? $body[FeedSettingKey::FEED_TITLE->value]
            : 'Latest Confessions';
        $this->settingRepo->upsert(FeedSettingKey::FEED_TITLE->value, $title);

        $desc = isset($body[FeedSettingKey::FEED_DESCRIPTION->value]) && is_string($body[FeedSettingKey::FEED_DESCRIPTION->value])
            ? $body[FeedSettingKey::FEED_DESCRIPTION->value]
            : 'Community confessions and stories';
        $this->settingRepo->upsert(FeedSettingKey::FEED_DESCRIPTION->value, $desc);

        $this->feedService->clearCache();
        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'feed.settings_update']);

        $msg = $this->translator->get(FeedLang::SETTINGS_UPDATED->value, [], null, FeedProvider::VENDOR_NAMESPACE);
        $target = $this->router?->url(FeedRoute::ADMIN_INDEX->value) ?? '/en/admin/feed';

        return $this->responder->respondOrRedirect(
            $httpRequest,
            new FeedActionResponse(true, $msg),
            HttpStatus::OK,
            $target,
            $this->session,
            $msg,
        );
    }

    private function actorId(ServerRequestInterface $request): int
    {
        $attr = $request->getAttribute('user_id');

        return is_numeric($attr) ? (int) $attr : 0;
    }
}
