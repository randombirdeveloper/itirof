<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Controllers;

use App\Contracts\AuthServiceInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Enums\RouteName;
use App\Enums\SessionKey;
use App\Exceptions\AuthenticationException;
use App\Exceptions\ValidationException;
use App\Http\JsonResponder;
use Extensions\TwoFactor\DTO\Request\DisableTwoFactorRequest;
use Extensions\TwoFactor\DTO\Request\EnrollTwoFactorRequest;
use Extensions\TwoFactor\DTO\Request\VerifyTwoFactorRequest;
use Extensions\TwoFactor\DTO\Response\TwoFactorActionResponse;
use Extensions\TwoFactor\Enums\TwoFactorLang;
use Extensions\TwoFactor\Enums\TwoFactorRoute;
use Extensions\TwoFactor\Services\TwoFactorService;
use Extensions\TwoFactor\TwoFactorProvider;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class TwoFactorController
{
    public const string CHALLENGE_VIEW = 'partials/twofactor-challenge.twig';

    public function __construct(
        private TwoFactorService $twoFactor,
        private ViewRendererInterface $view,
        private JsonResponder $responder,
        private RouterInterface $router,
        private TranslatorInterface $translator,
        private ?SessionInterface $session = null,
        private ?AuthServiceInterface $auth = null,
    ) {}

    public function challenge(ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->resolvePendingOrActiveUserId($httpRequest);
        $locale = $this->translator->locale();

        return $this->view->renderResponse(self::CHALLENGE_VIEW, [
            'page_title' => $this->translator->get(TwoFactorLang::CHALLENGE_TITLE->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE),
            'user_id' => $userId,
            'verify_url' => $this->url(TwoFactorRoute::VERIFY->value),
        ]);
    }

    public function verify(VerifyTwoFactorRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->resolvePendingOrActiveUserId($httpRequest);
        $locale = $this->translator->locale();
        if (!$this->twoFactor->verifyForUser($userId, $request->code)) {
            throw new ValidationException([
                'code' => [$this->translator->get(TwoFactorLang::ERROR_INVALID_CODE->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE)],
            ]);
        }

        $message = $this->translator->get(TwoFactorLang::FLASH_VERIFIED->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE);
        $dto = new TwoFactorActionResponse('ok', $message, ['verified' => true]);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->router->url(RouteName::HOME),
            $this->session,
            $message,
        );
    }

    public function enroll(EnrollTwoFactorRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->requireAuthenticatedUserId($httpRequest);
        $locale = $this->translator->locale();
        $enrolled = $this->twoFactor->enrollUser($userId, 'user-' . $userId, $request->code);
        $message = $this->translator->get(TwoFactorLang::FLASH_ENROLLED->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE);
        $dto = new TwoFactorActionResponse('ok', $message, $enrolled);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::CREATED,
            $this->router->url(RouteName::HOME),
            $this->session,
            $message,
        );
    }

    public function disable(DisableTwoFactorRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $userId = $this->requireAuthenticatedUserId($httpRequest);
        $locale = $this->translator->locale();
        if ($request->code !== '' && !$this->twoFactor->verifyForUser($userId, $request->code)) {
            throw new ValidationException([
                'code' => [$this->translator->get(TwoFactorLang::ERROR_INVALID_CODE->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE)],
            ]);
        }

        $this->twoFactor->disableForUser($userId);
        $message = $this->translator->get(TwoFactorLang::FLASH_DISABLED->value, [], $locale, TwoFactorProvider::VENDOR_NAMESPACE);
        $dto = new TwoFactorActionResponse('ok', $message);

        return $this->responder->respondOrRedirect(
            $httpRequest,
            $dto,
            HttpStatus::OK,
            $this->router->url(RouteName::HOME),
            $this->session,
            $message,
        );
    }

    private function resolvePendingOrActiveUserId(ServerRequestInterface $request): int
    {
        $pending = $this->session?->get(SessionKey::AUTH_PENDING_USER);
        if (is_numeric($pending) && (int) $pending > 0) {
            return (int) $pending;
        }

        return $this->requireAuthenticatedUserId($request);
    }

    private function requireAuthenticatedUserId(ServerRequestInterface $request): int
    {
        $userId = $request->getAttribute('user_id')
            ?? $request->getAttribute('auth_user_id')
            ?? $this->auth?->currentUser()?->id();
        if (!is_int($userId) || $userId <= 0) {
            throw new AuthenticationException(LangKey::ERROR_UNAUTHORIZED);
        }

        return $userId;
    }

    private function url(string $routeName): string
    {
        if (!isset($this->router->routes()[$routeName])) {
            return '';
        }

        return $this->router->url($routeName, [], $this->translator->locale());
    }
}
