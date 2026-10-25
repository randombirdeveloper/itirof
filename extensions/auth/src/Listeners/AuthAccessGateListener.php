<?php

declare(strict_types=1);

namespace Extensions\Auth\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Enums\HookName;
use App\Hooks\HookContext;
use Extensions\Auth\Services\AuthPortalService;

final readonly class AuthAccessGateListener implements FilterListenerInterface
{
    public function __construct(
        private AuthPortalService $portal,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        if ($value === false) {
            return false;
        }

        if ($context->hookName === HookName::AUTH_BEFORE_REGISTER->value) {
            return $this->portal->isRegistrationAllowed();
        }

        if ($context->hookName === HookName::AUTH_BEFORE_LOGIN->value) {
            return $this->portal->isLoginAllowed();
        }

        return $value;
    }
}
