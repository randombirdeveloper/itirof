<?php

declare(strict_types=1);

namespace App\Contracts;

interface HttpClientInterface
{
    public function validateTargetUrl(string $url): string;

    public function get(string $url, array $headers = []): array;
}
