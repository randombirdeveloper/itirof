<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Contracts\LocalizedDateInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\ConfigKey;
use App\Enums\Locale;
use App\I18n\Translator;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final readonly class LocalizedDate implements LocalizedDateInterface
{
    public function __construct(
        private TranslatorInterface $translator = new Translator(),
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function nowUtc(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function format(DateTimeInterface|string $date, ?Locale $locale = null, ?string $timezone = null): string
    {
        $targetLocale = $locale ?? $this->translator->locale();
        $tzName = $timezone ?? $this->config->getString(ConfigKey::APP_TIMEZONE, 'UTC');
        $tz = new DateTimeZone($tzName !== '' ? $tzName : 'UTC');

        $dt = $this->parse($date)->setTimezone($tz);

        return match ($targetLocale) {
            Locale::TR => $dt->format('d.m.Y H:i'),
            Locale::EN => $dt->format('Y-m-d H:i'),
        };
    }

    public function iso8601(DateTimeInterface|string $date): string
    {
        return $this->parse($date)->setTimezone(new DateTimeZone('UTC'))->format(DATE_ATOM);
    }

    private function parse(DateTimeInterface|string $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeImmutable) {
            return $date;
        }
        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date);
        }

        return new DateTimeImmutable($date, new DateTimeZone('UTC'));
    }
}
