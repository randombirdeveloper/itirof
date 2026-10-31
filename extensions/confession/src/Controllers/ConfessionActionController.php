<?php

declare(strict_types=1);

namespace Extensions\Confession\Controllers;

use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Exceptions\NotFoundException;
use App\Http\JsonResponder;
use Extensions\Confession\DTO\Request\CreateAppealRequest;
use Extensions\Confession\DTO\Request\CreateCommentRequest;
use Extensions\Confession\DTO\Request\CreateConfessionRequest;
use Extensions\Confession\DTO\Request\LookupAppealRequest;
use Extensions\Confession\DTO\Request\ToggleReactionRequest;
use Extensions\Confession\DTO\Response\ConfessionActionResponse;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Enums\ConfessionRoute;
use Extensions\Confession\Services\AppealService;
use Extensions\Confession\Services\CommentService;
use Extensions\Confession\Services\ConfessionService;
use Extensions\Confession\Services\ReactionService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ConfessionActionController
{
    public function __construct(
        private ConfessionService $confessions,
        private CommentService $comments,
        private ReactionService $reactions,
        private AppealService $appeals,
        private TranslatorInterface $translator,
        private JsonResponder $responder = new JsonResponder(),
        private ?RouterInterface $router = null,
        private ?SessionInterface $session = null,
    ) {}

    public function storeConfession(CreateConfessionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $confession = $this->confessions->create($request, $this->actorId($httpRequest), $this->clientIp($httpRequest));
        $confessionId = $confession->id() ?? 0;
        $message = $this->translator->get(ConfessionLang::MSG_CONFESSION_CREATED->value);
        $dto = new ConfessionActionResponse(
            action: 'confession.store',
            message: $message,
            payload: [
                'id' => $confessionId,
                'serial_code' => $confession->serialCode(),
                'slug' => $confession->slug(),
                'status' => $confession->status()->value,
                'op_token' => $this->confessions->generateOpToken($confessionId),
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(ConfessionRoute::HOME->value),
            $this->session,
            $message,
        );
    }

    public function storeComment(CreateCommentRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $comment = $this->comments->create($request->id, $request, $this->actorId($httpRequest), $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_COMMENT_CREATED->value);
        $dto = new ConfessionActionResponse(
            action: 'comment.store',
            message: $message,
            payload: [
                'id' => $comment->id() ?? 0,
                'confession_id' => $comment->confessionId(),
                'status' => $comment->status()->value,
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(ConfessionRoute::HOME->value),
            $this->session,
            $message,
        );
    }

    public function toggleReaction(ToggleReactionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $seed = $this->clientIp($httpRequest) ?? '127.0.0.1';
        $result = $this->reactions->toggle($request, $seed);
        $dto = new ConfessionActionResponse(
            action: 'reaction.toggle',
            message: $this->translator->get(ConfessionLang::MSG_REACTION_TOGGLED->value),
            payload: $result,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    public function storeAppeal(CreateAppealRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $appeal = $this->appeals->create($request, $this->actorId($httpRequest), $this->clientIp($httpRequest));
        $message = $this->translator->get(ConfessionLang::MSG_APPEAL_CREATED->value, ['code' => $appeal->trackingCode()]);
        $dto = new ConfessionActionResponse(
            action: 'appeal.store',
            message: $message,
            payload: [
                'id' => $appeal->id() ?? 0,
                'tracking_code' => $appeal->trackingCode(),
            ],
        );

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->url(ConfessionRoute::APPEAL->value),
            $this->session,
            $message,
        );
    }

    public function lookupAppeal(LookupAppealRequest $request): ResponseInterface
    {
        $status = $this->appeals->findStatusByTrackingCode($request->tracking_code, $this->translator->locale());
        if ($status === null) {
            throw new NotFoundException(LangKey::ERROR_NOT_FOUND);
        }

        $dto = new ConfessionActionResponse(
            action: 'appeal.lookup',
            message: $this->translator->get(ConfessionLang::MSG_APPEAL_STATUS_FOUND->value),
            payload: $status,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function actorId(ServerRequestInterface $request): ?int
    {
        $id = $request->getAttribute('auth_user_id');

        return is_int($id) && $id > 0 ? $id : null;
    }

    private function url(string $routeName): string
    {
        if ($this->router === null || !isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, [], $this->translator->locale());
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
