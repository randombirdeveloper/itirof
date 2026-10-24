<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\SanitizerInterface;

final readonly class Sanitizer implements SanitizerInterface
{
    public function cleanText(string $input): string
    {
        $stripped = strip_tags($input);
        $noControl = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $stripped);

        return trim($noControl);
    }

    public function escapeHtml(string $input): string
    {
        return htmlspecialchars($input, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function escapeAttribute(string $input): string
    {
        return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function escapeJs(mixed $value): string
    {
        $encoded = json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE,
        );

        return is_string($encoded) ? $encoded : '""';
    }

    public function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $normalized = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $trimmed));
        foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $forbidden) {
            if (str_starts_with($normalized, $forbidden)) {
                return '';
            }
        }

        return $this->escapeAttribute($trimmed);
    }
}
