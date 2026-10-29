<?php

declare(strict_types=1);

namespace Extensions\Seo\DTO;

final readonly class CreateRedirectDto
{
    public function __construct(
        public string $sourcePath,
        public string $targetUrl,
        public int $statusCode = 301,
        public bool $isActive = true,
    ) {}
}
