<?php

declare(strict_types=1);

namespace Extensions\Poll\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\RouteName;
use App\Http\JsonResponder;
use Extensions\Poll\DTO\Request\CreatePollRequest;
use Extensions\Poll\DTO\Request\DeletePollRequest;
use Extensions\Poll\DTO\Request\UpdatePollStatusRequest;
use Extensions\Poll\DTO\Response\PollActionResponse;
use Extensions\Poll\Enums\PollLang;
use Extensions\Poll\Enums\PollRoute;
use Extensions\Poll\PollProvider;
use Extensions\Poll\Services\PollAdminService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PollAdminController
{
    public const string ADMIN_VIEW = 'pages/poll-admin.twig';

    public function __construct(
        private PollAdminService $admin,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
        private ?RouterInterface $router = null,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function index(): ResponseInterface
    {
        $locale = $this->translator->locale();
        $data = $this->admin->dashboardData($locale);

        return $this->view->renderResponse(
            self::ADMIN_VIEW,
            array_merge($data, [
                'page_name' => PollRoute::ADMIN_INDEX->value,
                'page_title' => $this->translator->get(PollLang::UI_TITLE->value, [], $locale, PollProvider::VENDOR_NAMESPACE),
                'home_url' => $this->url(RouteName::HOME->value),
                'admin_url' => $this->url(PollRoute::ADMIN_INDEX->value),
                'poll_store_url' => $this->url(PollRoute::ADMIN_STORE->value),
                'poll_status_url' => $this->url(PollRoute::ADMIN_STATUS->value),
                'poll_delete_url' => $this->url(PollRoute::ADMIN_DELETE->value),
            ]),
        );
    }

    public function store(CreatePollRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $poll = $this->admin->createPoll($request, null, $this->clientIp($httpRequest));
        $dto = new PollActionResponse(
            action: 'poll.create',
            message: $this->translator->get(PollLang::MSG_POLL_CREATED->value, [], null, PollProvider::VENDOR_NAMESPACE),
            payload: [
                'id' => $poll->id() ?? 0,
                'slug' => $poll->slug(),
                'status' => $poll->status()->value,
                'placement' => $poll->placement()->value,
                'page_scope' => $poll->pageScope()->value,
            ],
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function updateStatus(UpdatePollStatusRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $poll = $this->admin->updateStatus($request, null, $this->clientIp($httpRequest));
        $dto = new PollActionResponse(
            action: 'poll.update',
            message: $this->translator->get(PollLang::MSG_POLL_UPDATED->value, [], null, PollProvider::VENDOR_NAMESPACE),
            payload: [
                'id' => $poll->id() ?? 0,
                'slug' => $poll->slug(),
                'status' => $poll->status()->value,
                'placement' => $poll->placement()->value,
                'page_scope' => $poll->pageScope()->value,
            ],
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function delete(DeletePollRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->admin->deletePoll($request, null, $this->clientIp($httpRequest));
        $dto = new PollActionResponse(
            action: 'poll.delete',
            message: $this->translator->get(PollLang::MSG_POLL_DELETED->value, [], null, PollProvider::VENDOR_NAMESPACE),
            payload: ['id' => $request->poll_id],
        );

        return $this->responder->respond($dto, HttpStatus::OK);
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
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
