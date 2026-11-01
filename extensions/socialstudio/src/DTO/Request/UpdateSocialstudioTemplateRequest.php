<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateSocialstudioTemplateRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $template_id,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MIN_LENGTH, '2')]
        #[Rule(RuleName::MAX_LENGTH, '120')]
        public string $title,
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '16')]
        public string $aspect_ratio = '9:16',
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::MAX_LENGTH, '32')]
        public string $gradient_preset = 'crimson',
    ) {}
}
