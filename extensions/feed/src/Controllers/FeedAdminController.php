<?php

declare(strict_types=1);

namespace Extensions\Feed\Controllers;

use App\Contracts\AuditLoggerInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\DTO\Request\RequestDtoFactory;
use App\Enums\HttpStatus;
use App\Enums\SecurityEvent;
use App\Http\JsonResponder;
use Extensions\Feed\DTO\FeedActionResponse;
use Extensions\Feed\DTO\Request\UpdateFeedSettingsRequest;
use Extensions\Feed\Enums\FeedIcon;
use Extensions\Feed\Enums\FeedLang;
use Extensions\Feed\Enums\FeedRoute;
use Extensions\Feed\FeedProvider;
use Extensions\Feed\Services\FeedService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FeedAdminController
{
    public const string ADMIN_VIEW = 'admin/feed.twig';

    public function __construct(
        private FeedService $feedService,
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
        $dto = $this->feedService->getSettingsDto();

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

    public function update(ServerRequestInterface $httpRequest, ?UpdateFeedSettingsRequest $request = null): ResponseInterface
    {
        $dto = $request ?? $this->dtoFactory->fromRequest(UpdateFeedSettingsRequest::class, $httpRequest);
        if ($dto instanceof UpdateFeedSettingsRequest) {
            $this->feedService->updateSettings($dto);
        }

        $this->audit?->record(SecurityEvent::EXTENSION_ACTION, $this->actorId($httpRequest), ['action' => 'feed.settings_update']);

        $msg = $this->translator->get(FeedLang::SETTINGS_UPDATED->value, [], null, FeedProvider::VENDOR_NAMESPACE);
        $target = $this->router?->url(FeedRoute::ADMIN_INDEX->value) ?? '/' . $this->translator->locale()->value;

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
