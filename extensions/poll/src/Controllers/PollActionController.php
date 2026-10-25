<?php

declare(strict_types=1);

namespace Extensions\Poll\Controllers;

use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\HttpStatus;
use App\Enums\SessionKey;
use App\Http\JsonResponder;
use Extensions\Poll\DTO\Request\VotePollRequest;
use Extensions\Poll\DTO\Response\PollActionResponse;
use Extensions\Poll\Enums\PollLang;
use Extensions\Poll\PollProvider;
use Extensions\Poll\Services\PollService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class PollActionController
{
    public function __construct(
        private PollService $polls,
        private TranslatorInterface $translator,
        private ?SessionInterface $session = null,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function vote(VotePollRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->currentUserId();
        $ip = $this->clientIp($httpRequest);
        $fingerprint = $this->resolveVoterFingerprint($userId, $ip, $httpRequest);

        $updatedPoll = $this->polls->vote($request, $fingerprint, $userId, $ip);
        $dto = new PollActionResponse(
            action: 'poll.vote',
            message: $this->translator->get(PollLang::MSG_VOTE_RECORDED->value, [], null, PollProvider::VENDOR_NAMESPACE),
            payload: $updatedPoll,
        );

        return $this->responder->respond($dto, HttpStatus::OK);
    }

    private function currentUserId(): ?int
    {
        if ($this->session === null) {
            return null;
        }
        $raw = $this->session->get(SessionKey::USER_ID);

        return is_int($raw) && $raw > 0 ? $raw : null;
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

    private function resolveVoterFingerprint(?int $userId, ?string $ip, ServerRequestInterface $request): string
    {
        if ($userId !== null && $userId > 0) {
            return hash_hmac('sha256', 'user:' . $userId, 'poll-voter-v1');
        }

        return hash_hmac('sha256', 'ip:' . ($ip ?? '127.0.0.1'), 'poll-voter-v1');
    }
}
