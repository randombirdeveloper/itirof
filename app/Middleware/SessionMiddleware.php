<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\SessionInterface;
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

        $now = time();
        $lastCookieTime = $this->session->get('_last_cookie_ts');
        $isNewSession = $incomingId === null || $incomingId !== $this->session->id();
        $shouldSlideCookie = is_numeric($userId)
            && (!is_numeric($lastCookieTime) || ($now - (int) $lastCookieTime) >= 300);

        if (!$isNewSession && !$shouldSlideCookie) {
            return $response;
        }

        if (is_numeric($userId)) {
            $this->session->set('_last_cookie_ts', $now);
        }

        $isHttps = $request->getUri()->getScheme() === 'https'
            || strtolower(trim($request->getHeaderLine('X-Forwarded-Proto'))) === 'https';

        return $response->withAddedHeader('Set-Cookie', $this->session->cookieHeader($isHttps));
    }
}
