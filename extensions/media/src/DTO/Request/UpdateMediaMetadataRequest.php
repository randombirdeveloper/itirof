<?php

declare(strict_types=1);

namespace Extensions\Media\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UpdateMediaMetadataRequest
{
    public function __construct(
        #[Rule(RuleName::REQUIRED)]
        #[Rule(RuleName::INTEGER)]
        #[Rule(RuleName::POSITIVE)]
        public int $id,
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $alt_text_en = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $alt_text_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '500')]
        public string $caption_en = '',
        #[Rule(RuleName::MAX_LENGTH, '500')]
        public string $caption_tr = '',
    ) {}
}
