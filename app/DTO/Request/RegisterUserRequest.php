<?php

declare(strict_types=1);

namespace App\DTO\Request;

use App\Attributes\Rule;
use App\Enums\Locale;
use App\Enums\RuleName;

final readonly class RegisterUserRequest
{
    public function __construct(
        #[Rule(RuleName::EMAIL), Rule(RuleName::MAX_LENGTH, 190)]
        public string $email,
        #[Rule(RuleName::MIN_LENGTH, 12), Rule(RuleName::MAX_LENGTH, 255)]
        public string $password,
        #[Rule(RuleName::IN_LOCALES)]
        public Locale $locale = Locale::EN,
        #[Rule(RuleName::MAX_LENGTH, 100)]
        public string $name = '',
    ) {}
}
