<?php

declare(strict_types=1);

namespace App\Support;

final readonly class HtmlMinifier
{
    public function minify(string $html): string
    {
        $preserved = [];
        $placeholder = '___MIN_BLOCK_';
        $index = 0;

        $sanitized = preg_replace_callback(
            '#<(pre|textarea|script)[^>]*>.*?</\1>#is',
            static function (array $matches) use (&$preserved, &$index, $placeholder): string {
                $key = $placeholder . ($index++) . '___';
                $preserved[$key] = $matches[0];

                return $key;
            },
            $html,
        );

        if (!is_string($sanitized)) {
            return $html;
        }

        $minified = preg_replace('/>\s+</', '><', $sanitized);
        $minified = preg_replace('/\s{2,}/', ' ', is_string($minified) ? $minified : $sanitized);

        if (!is_string($minified)) {
            return $html;
        }

        return strtr(trim($minified), $preserved);
    }
}
