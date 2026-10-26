<?php

declare(strict_types=1);

namespace Extensions\Poll\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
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
        private ?SessionInterface $session = null,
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
        $poll = $this->admin->createPoll($request, $this->actorId($httpRequest), $this->clientIp($httpRequest));
        $message = $this->translator->get(PollLang::MSG_POLL_CREATED->value, [], null, PollProvider::VENDOR_NAMESPACE);
        $dto = new PollActionResponse(
            action: 'poll.create',
            message: $message,
            payload: [
                'id' => $poll->id() ?? 0,
                'slug' => $poll->slug(),
                'status' => $poll->status()->value,
                'placement' => $poll->placement()->value,
                'page_scope' => $poll->pageScope()->value,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(PollRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function updateStatus(UpdatePollStatusRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $poll = $this->admin->updateStatus($request, $this->actorId($httpRequest), $this->clientIp($httpRequest));
        $message = $this->translator->get(PollLang::MSG_POLL_UPDATED->value, [], null, PollProvider::VENDOR_NAMESPACE);
        $dto = new PollActionResponse(
            action: 'poll.update',
            message: $message,
            payload: [
                'id' => $poll->id() ?? 0,
                'slug' => $poll->slug(),
                'status' => $poll->status()->value,
                'placement' => $poll->placement()->value,
                'page_scope' => $poll->pageScope()->value,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(PollRoute::ADMIN_INDEX->value),
            $this->session,
            $message,
        );
    }

    public function delete(DeletePollRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $this->admin->deletePoll($request, $this->actorId($httpRequest), $this->clientIp($httpRequest));
        $message = $this->translator->get(PollLang::MSG_POLL_DELETED->value, [], null, PollProvider::VENDOR_NAMESPACE);
        $dto = new PollActionResponse(
            action: 'poll.delete',
            message: $message,
            payload: ['id' => $request->poll_id],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->url(PollRoute::ADMIN_INDEX->value),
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
