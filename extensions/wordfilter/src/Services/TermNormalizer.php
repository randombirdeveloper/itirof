<?php

declare(strict_types=1);

namespace Extensions\Wordfilter\Services;

use Extensions\Wordfilter\Enums\WordfilterMatchMode;

final class TermNormalizer
{
    private const array CHAR_MAP = [
        "\u{200B}" => '',
        "\u{200C}" => '',
        "\u{200D}" => '',
        "\u{FEFF}" => '',
        "\u{00AD}" => '',
        'İ' => 'i',
        'I' => 'i',
        'ı' => 'i',
        'Ç' => 'c',
        'ç' => 'c',
        'Ğ' => 'g',
        'ğ' => 'g',
        'Ö' => 'o',
        'ö' => 'o',
        'Ş' => 's',
        'ş' => 's',
        'Ü' => 'u',
        'ü' => 'u',
        'Â' => 'a',
        'â' => 'a',
        'Î' => 'i',
        'î' => 'i',
        'Û' => 'u',
        'û' => 'u',
        '0' => 'o',
        '1' => 'i',
        '3' => 'e',
        '4' => 'a',
        '5' => 's',
        '@' => 'a',
        '$' => 's',
    ];

    public function normalize(string $input): string
    {
        $mapped = strtr($input, self::CHAR_MAP);
        $lower = function_exists('mb_strtolower') ? mb_strtolower($mapped, 'UTF-8') : strtolower($mapped);
        $joinedPunct = (string) preg_replace('/(?<=[a-z0-9])[._*\-]+(?=[a-z0-9])/', '', $lower);
        $cleaned = (string) preg_replace('/[^a-z0-9\s]+/', ' ', $joinedPunct);
        $collapsedSpaces = trim((string) preg_replace('/\s+/', ' ', $cleaned));
        $joinedSingleLetters = (string) preg_replace_callback(
            '/\b(?:[a-z]\s+){2,}[a-z]\b/',
            static fn(array $match): string => (string) preg_replace('/\s+/', '', $match[0]),
            $collapsedSpaces,
        );

        return (string) preg_replace('/([a-z])\1+/', '$1', $joinedSingleLetters);
    }

    public function matches(string $rawText, string $normalizedTerm, WordfilterMatchMode $mode): bool
    {
        $target = trim($normalizedTerm);
        if ($target === '') {
            return false;
        }
        $normalizedText = $this->normalize($rawText);
        if ($normalizedText === '') {
            return false;
        }

        if ($mode === WordfilterMatchMode::CONTAINS) {
            if (str_contains($normalizedText, $target)) {
                return true;
            }
            $compactText = str_replace(' ', '', $normalizedText);
            $compactTarget = str_replace(' ', '', $target);

            return $compactTarget !== '' && str_contains($compactText, $compactTarget);
        }

        if (str_contains($target, ' ')) {
            return str_contains(' ' . $normalizedText . ' ', ' ' . $target . ' ');
        }

        $tokens = explode(' ', $normalizedText);

        return in_array($target, $tokens, true);
    }
}
