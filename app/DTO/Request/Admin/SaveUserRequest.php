<?php

declare(strict_types=1);

namespace App\DTO\Request\Admin;

use App\Attributes\Rule;
use App\Enums\Locale;
use App\Enums\RuleName;
use App\Enums\UserStatus;

final readonly class SaveUserRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MIN_LENGTH, 2), Rule(RuleName::MAX_LENGTH, 120)]
        public string $name,
        #[Rule(RuleName::REQUIRED), Rule(RuleName::MAX_LENGTH, 180)]
        public string $email,
        #[Rule(RuleName::REQUIRED)]
        public UserStatus $status = UserStatus::ACTIVE,
        public Locale $locale = Locale::TR,
        #[Rule(RuleName::MIN_LENGTH, 6), Rule(RuleName::MAX_LENGTH, 128)]
        public ?string $password = null,
        public array $roles = [],
        #[Rule(RuleName::INTEGER), Rule(RuleName::POSITIVE)]
        public ?int $user_id = null,
    ) {}
}
