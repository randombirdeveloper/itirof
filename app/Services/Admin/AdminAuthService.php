<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Config\ConfigRepository;
use App\Contracts\AuthorizerInterface;
use App\Contracts\AuthServiceInterface;
use App\Contracts\ConfigInterface;
use App\Contracts\CsrfGuardInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\RouterInterface;
use App\Contracts\SessionInterface;
use App\Contracts\TranslatorInterface;
use App\Contracts\UserRepositoryInterface;
use App\DTO\Request\LoginRequest;
use App\DTO\Response\AdminSessionPingResponse;
use App\DTO\Response\AuthStatusResponse;
use App\DTO\Response\UserResponse;
use App\Enums\AdminPageName;
use App\Enums\ConfigKey;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PermissionKey;
use App\Enums\RouteName;
use App\Enums\SessionKey;
use App\Exceptions\AuthorizationException;
use App\Exceptions\ValidationException;
use App\Http\Routing\Router;
use App\I18n\Translator;
use App\Mappers\UserMapper;
use App\Repositories\UserRepository;
use App\Services\PasswordResetService;

final readonly class AdminAuthService
{
    public function __construct(
        private AuthServiceInterface $auth,
        private AuthorizerInterface $authorizer,
        private TranslatorInterface $translator = new Translator(),
        private RouterInterface $router = new Router(),
        private UserMapper $mapper = new UserMapper(),
        private ?HookDispatcherInterface $hooks = null,
        private ?SessionInterface $session = null,
        private ?CsrfGuardInterface $csrf = null,
        private ConfigInterface $config = new ConfigRepository(),
        private ?PasswordResetService $passwordResets = null,
        private UserRepositoryInterface $users = new UserRepository(),
    ) {}

    public function isAuthenticatedAdmin(): bool
    {
        $user = $this->auth->currentUser();
        $userId = $user?->id() ?? 0;

        return $userId > 0 && $this->authorizer->can($userId, PermissionKey::ADMIN_ACCESS);
    }

    public function loginViewData(Locale $locale, ?string $errorMessage = null, string $emailValue = ''): array
    {
        $otherLocale = $locale === Locale::EN ? Locale::TR : Locale::EN;
        $routes = $this->router->routes();
        $loginActionUrl = isset($routes[RouteName::ADMIN_LOGIN_ACTION->value])
            ? $this->router->url(RouteName::ADMIN_LOGIN_ACTION, [], $locale)
            : '#';
        $switchLocaleUrl = isset($routes[RouteName::ADMIN_LOGIN->value])
            ? $this->router->url(RouteName::ADMIN_LOGIN, [], $otherLocale)
            : '/' . $otherLocale->value;
        $homeUrl = isset($routes[RouteName::HOME->value])
            ? $this->router->url(RouteName::HOME, [], $locale)
            : '/' . $locale->value;
        $forgotPasswordUrl = isset($routes[RouteName::ADMIN_FORGOT_PASSWORD->value])
            ? $this->router->url(RouteName::ADMIN_FORGOT_PASSWORD, [], $locale)
            : '/' . $locale->value . '/admin/forgot-password';

        return [
            'page_name' => AdminPageName::LOGIN->value,
            'page_title' => $this->translator->get(LangKey::ADMIN_LOGIN_TITLE),
            'page_subtitle' => $this->translator->get(LangKey::ADMIN_LOGIN_SUBTITLE),
            'login_badge' => $this->translator->get(LangKey::ADMIN_LOGIN_BADGE),
            'login_action_url' => $loginActionUrl,
            'forgot_password_url' => $forgotPasswordUrl,
            'home_url' => $homeUrl,
            'switch_locale_url' => $switchLocaleUrl,
            'switch_locale_label' => strtoupper($otherLocale->value),
            'error_message' => $errorMessage,
            'email_value' => $emailValue,
        ];
    }

    public function login(LoginRequest $dto, ?string $ipAddress = null): UserResponse
    {
        $user = $this->auth->attemptLogin($dto->email, $dto->password, $ipAddress);
        $userId = $user->id() ?? 0;

        if ($userId <= 0 || !$this->authorizer->can($userId, PermissionKey::ADMIN_ACCESS)) {
            $this->auth->logout($ipAddress);
            throw new AuthorizationException(LangKey::ERROR_FORBIDDEN);
        }

        if ($this->hooks !== null) {
            $this->hooks->filter(HookName::AUTH_CHALLENGE, false, [
                'user_id' => $userId,
                'is_admin' => true,
                'ip' => $ipAddress,
            ]);
        }

        return $this->mapper->toResponse($user);
    }

    public function logout(?string $ipAddress = null): AuthStatusResponse
    {
        $this->auth->logout($ipAddress);

        return new AuthStatusResponse('ok', LangKey::AUTH_LOGOUT_DONE->value);
    }

    public function pingSession(): AdminSessionPingResponse
    {
        $now = time();
        if ($this->session !== null) {
            $this->session->set(SessionKey::LAST_ACTIVE_AT, $now);
        }
        $idleTtl = $this->config->getInt(ConfigKey::SECURITY_SESSION_IDLE_TTL, 14400);
        $token = $this->csrf !== null ? $this->csrf->token() : '';

        return new AdminSessionPingResponse(
            status: 'ok',
            remainingSeconds: $idleTtl,
            csrfToken: $token,
        );
    }

    public function forgotPasswordViewData(Locale $locale, ?string $errorMessage = null, ?string $infoMessage = null, ?string $devLink = null): array
    {
        $routes = $this->router->routes();
        $otherLocale = $locale === Locale::EN ? Locale::TR : Locale::EN;
        $actionUrl = isset($routes[RouteName::ADMIN_FORGOT_PASSWORD_ACTION->value])
            ? $this->router->url(RouteName::ADMIN_FORGOT_PASSWORD_ACTION, [], $locale)
            : '/' . $locale->value . '/admin/forgot-password/submit';
        $loginUrl = isset($routes[RouteName::ADMIN_LOGIN->value])
            ? $this->router->url(RouteName::ADMIN_LOGIN, [], $locale)
            : '/' . $locale->value . '/admin/sign-in';
        $homeUrl = isset($routes[RouteName::HOME->value])
            ? $this->router->url(RouteName::HOME, [], $locale)
            : '/' . $locale->value;
        $switchLocaleUrl = isset($routes[RouteName::ADMIN_FORGOT_PASSWORD->value])
            ? $this->router->url(RouteName::ADMIN_FORGOT_PASSWORD, [], $otherLocale)
            : null;

        return [
            'page_name' => AdminPageName::LOGIN->value,
            'page_title' => $this->translator->get(LangKey::ADMIN_FORGOT_PASSWORD_TITLE),
            'page_subtitle' => $this->translator->get(LangKey::ADMIN_FORGOT_PASSWORD_SUBTITLE),
            'login_badge' => $this->translator->get(LangKey::ADMIN_LOGIN_BADGE),
            'action_url' => $actionUrl,
            'login_url' => $loginUrl,
            'home_url' => $homeUrl,
            'switch_locale_url' => $switchLocaleUrl,
            'switch_locale_label' => strtoupper($otherLocale->value),
            'error_message' => $errorMessage,
            'info_message' => $infoMessage,
            'dev_link' => $devLink,
        ];
    }

    public function resetPasswordViewData(Locale $locale, string $token, ?string $errorMessage = null): array
    {
        $routes = $this->router->routes();
        $otherLocale = $locale === Locale::EN ? Locale::TR : Locale::EN;
        $actionUrl = isset($routes[RouteName::ADMIN_RESET_PASSWORD_ACTION->value])
            ? $this->router->url(RouteName::ADMIN_RESET_PASSWORD_ACTION, [], $locale)
            : '/' . $locale->value . '/admin/reset-password/submit';
        $loginUrl = isset($routes[RouteName::ADMIN_LOGIN->value])
            ? $this->router->url(RouteName::ADMIN_LOGIN, [], $locale)
            : '/' . $locale->value . '/admin/sign-in';
        $homeUrl = isset($routes[RouteName::HOME->value])
            ? $this->router->url(RouteName::HOME, [], $locale)
            : '/' . $locale->value;
        $switchLocaleUrl = isset($routes[RouteName::ADMIN_RESET_PASSWORD->value])
            ? $this->router->url(RouteName::ADMIN_RESET_PASSWORD, ['token' => $token], $otherLocale)
            : null;

        return [
            'page_name' => AdminPageName::LOGIN->value,
            'page_title' => $this->translator->get(LangKey::ADMIN_RESET_PASSWORD_TITLE),
            'page_subtitle' => $this->translator->get(LangKey::ADMIN_RESET_PASSWORD_SUBTITLE),
            'login_badge' => $this->translator->get(LangKey::ADMIN_LOGIN_BADGE),
            'action_url' => $actionUrl,
            'token' => $token,
            'login_url' => $loginUrl,
            'home_url' => $homeUrl,
            'switch_locale_url' => $switchLocaleUrl,
            'switch_locale_label' => strtoupper($otherLocale->value),
            'error_message' => $errorMessage,
        ];
    }

    public function requestPasswordReset(string $email, ?string $ip = null): ?string
    {
        $normalizedEmail = strtolower(trim($email));
        $user = $this->users->findByEmail($normalizedEmail);
        if ($user === null || $user->id() === null) {
            return null;
        }

        if (!$this->authorizer->can($user->id(), PermissionKey::ADMIN_ACCESS)) {
            return null;
        }

        if ($this->passwordResets === null) {
            return null;
        }

        return $this->passwordResets->issueToken($normalizedEmail, 1800, $ip);
    }

    public function confirmPasswordReset(string $token, string $password, string $confirmPassword, ?string $ip = null): void
    {
        if ($password !== $confirmPassword) {
            throw new ValidationException(['password' => [$this->translator->get(LangKey::ADMIN_RESET_PASSWORD_MISMATCH)]]);
        }

        if ($this->passwordResets === null) {
            throw new ValidationException(['password' => [$this->translator->get(LangKey::ERROR_INTERNAL)]]);
        }

        $this->passwordResets->resetPassword($token, $password, $ip);
    }
}
