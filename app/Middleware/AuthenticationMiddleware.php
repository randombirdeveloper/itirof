<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\AuthServiceInterface;
use App\Contracts\LocaleResolverInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Entities\User;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Enums\RouteParam;
use App\Enums\SessionKey;
use App\Exceptions\AuthenticationException;
use App\I18n\LocaleResolver;
use App\Security\RememberMeService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::AUTHENTICATION, priority: 70, group: MiddlewareGroup::GLOBAL)]
final readonly class AuthenticationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private AuthServiceInterface $auth,
        private LocaleResolverInterface $localeResolver = new LocaleResolver(),
        private RememberMeService $rememberMe = new RememberMeService(),
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $this->auth->currentUser();
        $newRememberCookie = null;
        $clearRememberCookie = false;

        if ($user === null) {
            $cookies = $request->getCookieParams();
            $rememberValue = $cookies[RememberMeService::COOKIE_NAME] ?? null;
            if (is_string($rememberValue) && $rememberValue !== '') {
                $serverParams = $request->getServerParams();
                $ip = is_string($serverParams['REMOTE_ADDR'] ?? null) ? $serverParams['REMOTE_ADDR'] : null;
                $ua = is_string($serverParams['HTTP_USER_AGENT'] ?? null) ? $serverParams['HTTP_USER_AGENT'] : null;
                $rotated = $this->rememberMe->verifyAndRotate($rememberValue, $ip, $ua);
                if (is_array($rotated) && isset($rotated['user']) && $rotated['user'] instanceof User) {
                    $user = $rotated['user'];
                    $newRememberCookie = is_string($rotated['new_cookie'] ?? null) ? $rotated['new_cookie'] : null;
                    $session = $request->getAttribute('session');
                    if ($session instanceof SessionInterface) {
                        $session->set(SessionKey::USER_ID, $user->id());
                        $session->set(SessionKey::LOCALE, $user->locale()->value);
                        $session->set('pwd_hash', hash('sha256', $user->passwordHash()));
                    }
                } else {
                    $clearRememberCookie = true;
                }
            }
        }

        if ($user !== null) {
            $request = $request
                ->withAttribute('auth_user', $user)
                ->withAttribute('user_id', $user->id())
                ->withAttribute('auth_user_id', $user->id())
                ->withAttribute('user_locale', $user->locale()->value);
            $locale = $this->localeResolver->resolve($request);
            $request = $request->withAttribute(RouteParam::LOCALE->value, $locale->value);
            $translator = $request->getAttribute('translator');
            if ($translator instanceof TranslatorInterface) {
                $translator->setLocale($locale);
            }
        } else {
            $request = $request
                ->withoutAttribute('auth_user')
                ->withoutAttribute('user_id')
                ->withoutAttribute('auth_user_id');
        }

        if ($request->getAttribute('require_auth', false) === true && $user === null) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        $response = $handler->handle($request);
        $isHttps = $request->getUri()->getScheme() === 'https'
            || strtolower(trim($request->getHeaderLine('X-Forwarded-Proto'))) === 'https';

        if ($newRememberCookie !== null) {
            $response = $response->withAddedHeader('Set-Cookie', $this->rememberMe->cookieHeader($newRememberCookie, $isHttps));
        } elseif ($clearRememberCookie) {
            $response = $response->withAddedHeader('Set-Cookie', $this->rememberMe->clearCookieHeader($isHttps));
        }

        return $response;
    }
}
