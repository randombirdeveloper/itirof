<?php

declare(strict_types=1);

namespace App\Contracts;

interface HttpClientInterface
{
    public function allowHost(string $host): void;

    public function validateTargetUrl(string $url): string;

    public function get(string $url, array $headers = []): array;

    public function postJson(string $url, array $payload, array $headers = [], int $timeoutSeconds = 5): array;
}
