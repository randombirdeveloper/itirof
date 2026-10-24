<?php

declare(strict_types=1);

namespace App\Contracts;

interface SanitizerInterface
{
    public function cleanText(string $input): string;

    public function escapeHtml(string $input): string;

    public function escapeAttribute(string $input): string;

    public function escapeJs(mixed $value): string;

    public function sanitizeUrl(string $url): string;
}
