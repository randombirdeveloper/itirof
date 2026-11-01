<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class DeleteSocialstudioTemplateRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $template_id,
    ) {}
}
