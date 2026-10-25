<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\SanitizerInterface;

final readonly class Sanitizer implements SanitizerInterface
{
    public function cleanText(string $input): string
    {
        $validUtf8 = mb_scrub($input, 'UTF-8');
        $stripped = strip_tags($validUtf8);
        $noControl = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200E}\x{200F}]/u', '', $stripped);
        $noZalgo = (string) preg_replace('/(\p{Mn}{2})\p{Mn}+/u', '$1', $noControl);

        return trim($noZalgo);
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

        $decoded = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/[\x00-\x1F\x7F]/', $decoded) === 1 || str_contains($decoded, '\\')) {
            return '';
        }

        $normalized = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $decoded));
        foreach (['javascript:', 'data:', 'vbscript:', 'file:', 'blob:'] as $forbidden) {
            if (str_starts_with($normalized, $forbidden)) {
                return '';
            }
        }

        if (str_starts_with($trimmed, '#')) {
            return preg_match('/^#[a-zA-Z0-9_-]*$/', $trimmed) === 1 ? $this->escapeAttribute($trimmed) : '';
        }

        if (str_starts_with($trimmed, '/')) {
            return preg_match('#^/[\s/\\\\]#', $trimmed) === 1 ? '' : $this->escapeAttribute($trimmed);
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return '';
        }
        if (in_array($scheme, ['http', 'https'], true) && (($parts['host'] ?? '') === '')) {
            return '';
        }

        return $this->escapeAttribute($trimmed);
    }
}
