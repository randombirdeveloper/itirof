<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\Locale;
use App\Enums\PropType;
use App\Exceptions\ValidationException;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use Extensions\Pagebuilder\Enums\PagebuilderLang;

final readonly class PropValueCoercer
{
    public function __construct(
        private ThemeComponentRegistryInterface $registry,
    ) {}

    public function validateNodeProps(ComponentDefinition $definition, array $rawProps): array
    {
        $schemaByName = [];
        foreach ($definition->props as $propDef) {
            if ($propDef instanceof PropDefinition) {
                $schemaByName[$propDef->name] = $propDef;
            }
        }

        foreach (array_keys($rawProps) as $propKey) {
            if (!is_string($propKey) || !isset($schemaByName[$propKey])) {
                throw new ValidationException(['props' => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
            }
        }

        $normalized = [];
        foreach ($schemaByName as $propName => $propDef) {
            $rawValue = $rawProps[$propName] ?? null;
            $normalized[$propName] = $propDef->translatable
                ? $this->validateTranslatableProp($propDef, $rawValue)
                : $this->validateScalarProp($propDef, $rawValue);
        }

        return $normalized;
    }

    public function validateTranslatableProp(PropDefinition $propDef, mixed $rawValue): array
    {
        if ($rawValue === null || $rawValue === []) {
            if ($propDef->required) {
                throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
            }

            return [];
        }
        if (!is_array($rawValue)) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        $localized = [];
        $firstNonEmpty = '';
        foreach ($rawValue as $localeKey => $val) {
            if (!is_string($localeKey) || Locale::tryFrom($localeKey) === null) {
                throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
            }
            $coerced = $this->coerceScalar($propDef, $val, false);
            $localized[$localeKey] = $coerced;
            if ($firstNonEmpty === '' && is_string($coerced) && trim($coerced) !== '') {
                $firstNonEmpty = $coerced;
            }
        }

        if ($firstNonEmpty !== '') {
            foreach (Locale::cases() as $locCase) {
                $existing = $localized[$locCase->value] ?? '';
                if (!is_string($existing) || trim($existing) === '') {
                    $localized[$locCase->value] = $firstNonEmpty;
                }
            }
        }

        $defaultText = $localized[Locale::EN->value] ?? '';
        if ($propDef->required && (!is_string($defaultText) || trim($defaultText) === '')) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        return $localized;
    }

    public function validateScalarProp(PropDefinition $propDef, mixed $rawValue): string|int|bool
    {
        if ($rawValue === null || $rawValue === '') {
            if ($propDef->default !== null) {
                return $this->coerceScalar($propDef, $propDef->default, $propDef->required);
            }
            if ($propDef->required) {
                throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
            }

            return match ($propDef->type) {
                PropType::INT => 0,
                PropType::BOOL => false,
                default => '',
            };
        }

        return $this->coerceScalar($propDef, $rawValue, $propDef->required);
    }

    private function coerceScalar(PropDefinition $propDef, mixed $value, bool $required): string|int|bool
    {
        return match ($propDef->type) {
            PropType::STRING, PropType::TEXT => $this->coerceString($propDef, $value, $required),
            PropType::INT => $this->coerceInt($propDef, $value),
            PropType::BOOL => $this->coerceBool($propDef, $value),
            PropType::ENUM => $this->coerceEnum($propDef, $value),
            PropType::CHOICE => $this->coerceChoice($propDef, $value, $required),
            PropType::URL => $this->coerceUrl($propDef, $value, $required),
        };
    }

    private function coerceString(PropDefinition $propDef, mixed $value, bool $required): string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }
        $str = (string) $value;
        if ($required && trim($str) === '') {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }
        if ($propDef->max !== null && mb_strlen($str) > $propDef->max) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        return $str;
    }

    private function coerceInt(PropDefinition $propDef, mixed $value): int
    {
        if (is_int($value)) {
            $intVal = $value;
        } elseif (is_string($value) && preg_match('/^-?[0-9]+$/', $value) === 1) {
            $intVal = (int) $value;
        } else {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        if ($propDef->max !== null && $intVal > $propDef->max) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        return $intVal;
    }

    private function coerceBool(PropDefinition $propDef, mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false') {
            return false;
        }

        throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
    }

    private function coerceEnum(PropDefinition $propDef, mixed $value): string
    {
        $str = is_int($value) ? (string) $value : $value;
        if (!is_string($str) || !in_array($str, $propDef->options, true)) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        return $str;
    }

    private function coerceChoice(PropDefinition $propDef, mixed $value, bool $required): string
    {
        if (!is_string($value)) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }
        if (!$required && $value === '') {
            return '';
        }
        $options = $this->registry->optionsFor((string) $propDef->source);
        if (!array_key_exists($value, $options)) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        return $value;
    }

    private function coerceUrl(PropDefinition $propDef, mixed $value, bool $required): string
    {
        if (!is_string($value)) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            if ($required) {
                throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
            }

            return '';
        }
        if ($propDef->max !== null && mb_strlen($trimmed) > $propDef->max) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $trimmed) === 1 || str_starts_with($trimmed, '//')) {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }
        if (preg_match('/^#[a-zA-Z0-9_-]*$/', $trimmed) === 1) {
            return $trimmed;
        }
        if (str_starts_with($trimmed, '/')) {
            if (preg_match('#^/[\s/\\\\]#', $trimmed) === 1) {
                throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
            }

            return $trimmed;
        }
        $parts = parse_url($trimmed);
        $scheme = is_array($parts) && is_string($parts['scheme'] ?? null) ? strtolower($parts['scheme']) : '';
        $host = is_array($parts) && is_string($parts['host'] ?? null) ? $parts['host'] : '';
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || !in_array($scheme, ['https', 'http'], true) || $host === '') {
            throw new ValidationException([$propDef->name => [PagebuilderLang::ERROR_INVALID_PROP->value]]);
        }

        return $trimmed;
    }
}
