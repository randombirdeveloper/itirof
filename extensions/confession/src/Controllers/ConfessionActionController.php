<?php

declare(strict_types=1);

namespace Extensions\Confession\Controllers;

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
    ) {}

    public function storeConfession(CreateConfessionRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $confession = $this->confessions->create($request, null, null);
        $dto = new ConfessionActionResponse(
            action: 'confession.store',
            message: $this->translator->get(ConfessionLang::MSG_CONFESSION_CREATED->value),
            payload: [
                'id' => $confession->id() ?? 0,
                'serial_code' => $confession->serialCode(),
                'slug' => $confession->slug(),
                'status' => $confession->status()->value,
            ],
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
    }

    public function storeComment(CreateCommentRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $comment = $this->comments->create($request->id, $request, null, null);
        $dto = new ConfessionActionResponse(
            action: 'comment.store',
            message: $this->translator->get(ConfessionLang::MSG_COMMENT_CREATED->value),
            payload: [
                'id' => $comment->id() ?? 0,
                'confession_id' => $comment->confessionId(),
                'status' => $comment->status()->value,
            ],
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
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
        $appeal = $this->appeals->create($request, null, $this->clientIp($httpRequest));
        $dto = new ConfessionActionResponse(
            action: 'appeal.store',
            message: $this->translator->get(ConfessionLang::MSG_APPEAL_CREATED->value, ['code' => $appeal->trackingCode()]),
            payload: [
                'id' => $appeal->id() ?? 0,
                'tracking_code' => $appeal->trackingCode(),
            ],
        );

        return $this->responder->respond($dto, HttpStatus::CREATED);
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
