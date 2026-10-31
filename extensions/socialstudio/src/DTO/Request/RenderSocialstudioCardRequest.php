<?php

declare(strict_types=1);

namespace Extensions\Socialstudio\DTO\Request;

final readonly class RenderSocialstudioCardRequest
{
    public function __construct(
        public int $id = 1,
        public string $ratio = '9:16',
        public string $quote = '',
        public string $locale = '',
    ) {}
}
