<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Attributes\MiddlewareMeta;
use App\Contracts\AuthServiceInterface;
use App\Enums\LangKey;
use App\Enums\MiddlewareGroup;
use App\Enums\MiddlewareName;
use App\Exceptions\AuthenticationException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[MiddlewareMeta(name: MiddlewareName::AUTHENTICATION, priority: 70, group: MiddlewareGroup::GLOBAL)]
final readonly class AuthenticationMiddleware implements MiddlewareInterface
{
    public function __construct(
        private AuthServiceInterface $auth,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $user = $this->auth->currentUser();
        if ($user !== null) {
            $request = $request
                ->withAttribute('auth_user', $user)
                ->withAttribute('user_id', $user->id())
                ->withAttribute('user_locale', $user->locale()->value);
        } else {
            $request = $request
                ->withoutAttribute('auth_user')
                ->withoutAttribute('user_id');
        }

        if ($request->getAttribute('require_auth', false) === true && $user === null) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        return $handler->handle($request);
    }
}
