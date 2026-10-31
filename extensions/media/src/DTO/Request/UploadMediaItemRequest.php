<?php

declare(strict_types=1);

namespace Extensions\Media\DTO\Request;

use App\Attributes\Rule;
use App\Enums\RuleName;

final readonly class UploadMediaItemRequest
{
    public function __construct(
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $alt_text_en = '',
        #[Rule(RuleName::MAX_LENGTH, '500')]
        public string $caption_en = '',
        #[Rule(RuleName::MAX_LENGTH, '255')]
        public string $alt_text_tr = '',
        #[Rule(RuleName::MAX_LENGTH, '500')]
        public string $caption_tr = '',
    ) {}

    public function toArray(): array
    {
        return [
            'alt_text_en' => $this->alt_text_en,
            'caption_en' => $this->caption_en,
            'alt_text_tr' => $this->alt_text_tr,
            'caption_tr' => $this->caption_tr,
        ];
    }
}
