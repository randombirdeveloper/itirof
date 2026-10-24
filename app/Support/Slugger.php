<?php

declare(strict_types=1);

namespace App\Support;

use App\Contracts\SluggerInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\I18n\Translator;

final readonly class Slugger implements SluggerInterface
{
    public function __construct(
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function slugify(string $text, ?Locale $locale = null): string
    {
        $targetLocale = $locale ?? $this->translator->locale();
        $map = [
            'Ş' => 's', 'ş' => 's',
            'İ' => 'i', 'ı' => 'i', 'I' => 'i',
            'Ğ' => 'g', 'ğ' => 'g',
            'Ü' => 'u', 'ü' => 'u',
            'Ö' => 'o', 'ö' => 'o',
            'Ç' => 'c', 'ç' => 'c',
            'ä' => 'a', 'ë' => 'e', 'ï' => 'i',
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
            'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o', 'û' => 'u',
        ];

        $replaced = strtr($text, $map);
        $lowered = $targetLocale === Locale::TR ? mb_strtolower($replaced, 'UTF-8') : strtolower($replaced);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $lowered);

        return trim($slug, '-');
    }
}
