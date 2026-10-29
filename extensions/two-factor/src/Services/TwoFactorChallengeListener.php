<?php

declare(strict_types=1);

namespace Extensions\TwoFactor\Services;

use App\Contracts\FilterListenerInterface;
use App\Hooks\HookContext;

final readonly class TwoFactorChallengeListener implements FilterListenerInterface
{
    public function __construct(
        private TwoFactorService $twoFactor,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        if ($value === true) {
            return true;
        }
        $rawId = $context->get('user_id');
        $userId = is_numeric($rawId) ? (int) $rawId : 0;

        return $this->twoFactor->isChallengeRequired($userId);
    }
}
