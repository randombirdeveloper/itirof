<?php

declare(strict_types=1);

namespace App\Scheduling;

use App\Enums\LangKey;
use App\Exceptions\ValidationException;
use DateTimeImmutable;

final class CronExpression
{
    public static function isDue(string $expression, DateTimeImmutable $time): bool
    {
        $fields = self::parseFields($expression);

        $values = [
            [(int) $time->format('i'), 0, 59],
            [(int) $time->format('G'), 0, 23],
            [(int) $time->format('j'), 1, 31],
            [(int) $time->format('n'), 1, 12],
            [(int) $time->format('w'), 0, 6],
        ];

        foreach ($fields as $index => $field) {
            if (!is_string($field)) {
                return false;
            }
            [$current, $min, $max] = $values[$index];
            if (!self::matchesField($field, $current, $min, $max)) {
                return false;
            }
        }

        return true;
    }

    public static function validate(string $expression): void
    {
        self::parseFields($expression);
    }

    private static function parseFields(string $expression): array
    {
        $parts = preg_split('/\s+/', trim($expression));
        if (!is_array($parts) || count($parts) !== 5) {
            throw new ValidationException([
                'cron' => [LangKey::VALIDATION_REQUIRED->value],
            ]);
        }

        $bounds = [
            [0, 59],
            [0, 23],
            [1, 31],
            [1, 12],
            [0, 6],
        ];

        foreach ($parts as $idx => $part) {
            [$min, $max] = $bounds[$idx];
            self::assertValidPart($part, $min, $max);
        }

        return $parts;
    }

    private static function assertValidPart(string $field, int $min, int $max): void
    {
        foreach (explode(',', $field) as $segment) {
            if ($segment === '*') {
                continue;
            }
            if (preg_match('/^\*\/(\d+)$/', $segment, $stepMatch) === 1) {
                $step = (int) $stepMatch[1];
                if ($step <= 0 || $step > $max) {
                    throw new ValidationException(['cron' => [LangKey::VALIDATION_REQUIRED->value]]);
                }
                continue;
            }
            if (preg_match('/^(\d+)-(\d+)(?:\/(\d+))?$/', $segment, $rangeMatch) === 1) {
                $start = (int) $rangeMatch[1];
                $end = (int) $rangeMatch[2];
                $step = isset($rangeMatch[3]) ? (int) $rangeMatch[3] : 1;
                if ($start < $min || $end > $max || $start > $end || $step <= 0) {
                    throw new ValidationException(['cron' => [LangKey::VALIDATION_REQUIRED->value]]);
                }
                continue;
            }
            if (preg_match('/^\d+$/', $segment) === 1) {
                $val = (int) $segment;
                if ($val < $min || $val > $max) {
                    throw new ValidationException(['cron' => [LangKey::VALIDATION_REQUIRED->value]]);
                }
                continue;
            }

            throw new ValidationException(['cron' => [LangKey::VALIDATION_REQUIRED->value]]);
        }
    }

    private static function matchesField(string $field, int $current, int $min, int $max): bool
    {
        foreach (explode(',', $field) as $segment) {
            if ($segment === '*') {
                return true;
            }
            if (preg_match('/^\*\/(\d+)$/', $segment, $stepMatch) === 1) {
                $step = max(1, (int) $stepMatch[1]);
                if (($current - $min) % $step === 0) {
                    return true;
                }
                continue;
            }
            if (preg_match('/^(\d+)-(\d+)(?:\/(\d+))?$/', $segment, $rangeMatch) === 1) {
                $start = (int) $rangeMatch[1];
                $end = (int) $rangeMatch[2];
                $step = isset($rangeMatch[3]) ? max(1, (int) $rangeMatch[3]) : 1;
                if ($current >= $start && $current <= $end && (($current - $start) % $step === 0)) {
                    return true;
                }
                continue;
            }
            if (preg_match('/^\d+$/', $segment) === 1 && (int) $segment === $current && $current >= $min && $current <= $max) {
                return true;
            }
        }

        return false;
    }
}
