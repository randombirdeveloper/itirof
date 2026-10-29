<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\SessionInterface;
use App\Enums\Environment;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Enums\SessionKey;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::SESSION, priority: 40, group: MiddlewareGroup::GLOBAL)]
final readonly class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private SessionInterface $session,
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $cookies = $request->getCookieParams();
        $incomingId = is_string($cookies['__Host-sid'] ?? null)
            ? $cookies['__Host-sid']
            : (is_string($cookies['sid'] ?? null) ? $cookies['sid'] : null);

        $this->session->start($incomingId);

        $userId = $this->session->get(SessionKey::USER_ID);
        $userLocale = $this->session->get(SessionKey::LOCALE);

        if (is_numeric($userId)) {
            $request = $request->withAttribute('user_id', (int) $userId);
        }
        if (is_string($userLocale) && $userLocale !== '') {
            $request = $request->withAttribute('user_locale', $userLocale);
        }

        $response = $handler->handle($request->withAttribute('session', $this->session));
        if (!$this->session->isPersisted()) {
            return $response;
        }

        if ($incomingId !== null && $incomingId === $this->session->id()) {
            return $response;
        }

        $isSecure = $this->config->environment() === Environment::PRODUCTION
            || $request->getUri()->getScheme() === 'https';

        return $response->withAddedHeader('Set-Cookie', $this->session->cookieHeader($isSecure));
    }
}
