<?php

declare(strict_types=1);

namespace App\DTO\Request;

use App\Attributes\Rule;
use App\Config\ConfigRepository;
use App\Contracts\ConfigInterface;
use App\Enums\LangKey;
use App\Enums\RuleName;
use App\Exceptions\ValidationException;
use BackedEnum;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;

final readonly class RequestDtoFactory
{
    public function __construct(
        private ConfigInterface $config = new ConfigRepository(),
    ) {}

    public function fromRequest(string $dtoClass, ServerRequestInterface $request): object
    {
        $query = $request->getQueryParams();
        if ($query === [] && $request->getUri()->getQuery() !== '') {
            $parsedQuery = [];
            parse_str($request->getUri()->getQuery(), $parsedQuery);
            $query = $parsedQuery;
        }
        $parsed = $request->getParsedBody();
        $body = is_array($parsed) ? $parsed : [];
        if ($body === []) {
            $rawBody = trim((string) $request->getBody());
            if (str_starts_with($rawBody, '{')) {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    $body = $decoded;
                }
            }
        }
        unset($body['_csrf']);
        $routeParams = $request->getAttribute('route_params');
        $params = is_array($routeParams) ? $routeParams : [];
        $merged = array_merge($query, $body, $params);

        if (!isset($merged['locale']) && class_exists($dtoClass) && property_exists($dtoClass, 'locale')) {
            $attrLocale = $request->getAttribute('locale');
            if (is_string($attrLocale) && $attrLocale !== '') {
                $merged['locale'] = $attrLocale;
            }
        }

        return $this->fromArray($dtoClass, $merged);
    }

    public function fromArray(string $dtoClass, array $input): object
    {
        if (!class_exists($dtoClass)) {
            throw new ValidationException(['dto' => [LangKey::ERROR_VALIDATION->value]]);
        }

        $reflection = new ReflectionClass($dtoClass);
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $parameters = $constructor->getParameters();
        $allowedNames = [];
        foreach ($parameters as $parameter) {
            $allowedNames[$parameter->getName()] = true;
        }

        $errors = [];
        foreach (array_keys($input) as $field) {
            if (is_string($field) && !isset($allowedNames[$field])) {
                $errors[$field][] = LangKey::VALIDATION_UNKNOWN_FIELD->value;
            }
        }

        $args = [];
        foreach ($parameters as $parameter) {
            $name = $parameter->getName();
            $hasValue = array_key_exists($name, $input);
            $rawValue = $hasValue ? $input[$name] : ($parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null);

            $fieldErrors = $this->validateRules($parameter, $rawValue, $hasValue);
            if ($fieldErrors !== []) {
                $errors[$name] = array_merge($errors[$name] ?? [], $fieldErrors);
                continue;
            }

            try {
                $args[] = $this->castValue($parameter, $rawValue);
            } catch (ValidationException $castException) {
                $errors[$name] = array_merge($errors[$name] ?? [], [LangKey::ERROR_VALIDATION->value]);
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $reflection->newInstanceArgs($args);
    }

    private function validateRules(ReflectionParameter $parameter, mixed $value, bool $hasValue): array
    {
        $rules = $this->collectRules($parameter);
        $errors = [];

        $isEmpty = !$hasValue || $value === null || $value === '';
        if ($isEmpty && !$parameter->allowsNull() && !$parameter->isDefaultValueAvailable()) {
            $errors[] = LangKey::VALIDATION_REQUIRED->value;

            return $errors;
        }

        if ($isEmpty) {
            return [];
        }

        foreach ($rules as $rule) {
            if (!$rule instanceof Rule) {
                continue;
            }
            $error = $this->checkSingleRule($rule, $value);
            if ($error !== null) {
                $errors[] = $error->value;
            }
        }

        return $errors;
    }

    private function collectRules(ReflectionParameter $parameter): array
    {
        $attributes = $parameter->getAttributes(Rule::class, ReflectionAttribute::IS_INSTANCEOF);
        $declaringClass = $parameter->getDeclaringClass();
        if ($declaringClass !== null && $declaringClass->hasProperty($parameter->getName())) {
            $prop = $declaringClass->getProperty($parameter->getName());
            $attributes = array_merge($attributes, $prop->getAttributes(Rule::class, ReflectionAttribute::IS_INSTANCEOF));
        }

        $rules = [];
        foreach ($attributes as $attr) {
            $rules[] = $attr->newInstance();
        }

        return $rules;
    }

    private function checkSingleRule(Rule $rule, mixed $value): ?LangKey
    {
        $strValue = $value instanceof BackedEnum ? (string) $value->value : (is_scalar($value) ? (string) $value : '');

        return match ($rule->name) {
            RuleName::REQUIRED => ($strValue === '') ? LangKey::VALIDATION_REQUIRED : null,
            RuleName::EMAIL => (filter_var($strValue, FILTER_VALIDATE_EMAIL) === false) ? LangKey::VALIDATION_EMAIL : null,
            RuleName::MIN_LENGTH => (mb_strlen($strValue) < (int) $rule->parameter) ? LangKey::VALIDATION_MIN_LENGTH : null,
            RuleName::MAX_LENGTH => (mb_strlen($strValue) > (int) $rule->parameter) ? LangKey::VALIDATION_MAX_LENGTH : null,
            RuleName::IN_LOCALES => !$this->isSupportedLocale($strValue) ? LangKey::VALIDATION_IN_LOCALES : null,
            RuleName::INTEGER => (filter_var($value, FILTER_VALIDATE_INT) === false) ? LangKey::VALIDATION_INTEGER : null,
            RuleName::POSITIVE => (!is_numeric($value) || (int) $value <= 0) ? LangKey::VALIDATION_POSITIVE : null,
        };
    }

    private function isSupportedLocale(string $value): bool
    {
        foreach ($this->config->supportedLocales() as $locale) {
            if ($locale instanceof BackedEnum && (string) $locale->value === $value) {
                return true;
            }
        }

        return false;
    }

    private function castValue(ReflectionParameter $parameter, mixed $value): mixed
    {
        if ($value === null || ($value === '' && $parameter->allowsNull())) {
            return null;
        }

        $type = $parameter->getType();
        if (!$type instanceof ReflectionNamedType) {
            return $value;
        }

        $typeName = $type->getName();
        if ($type->isBuiltin()) {
            return match ($typeName) {
                'int' => is_numeric($value) ? (int) $value : throw new ValidationException(),
                'float' => is_numeric($value) ? (float) $value : throw new ValidationException(),
                'bool' => is_bool($value) ? $value : in_array(strtolower((string) (is_scalar($value) ? $value : '')), ['1', 'true', 'on'], true),
                'string' => is_scalar($value) ? (string) $value : throw new ValidationException(),
                'array' => is_array($value) ? $value : throw new ValidationException(),
                default => $value,
            };
        }

        if (is_subclass_of($typeName, BackedEnum::class)) {
            if ($value instanceof $typeName) {
                return $value;
            }
            if (is_int($value) || is_string($value)) {
                $enum = $typeName::tryFrom($value);
                if ($enum !== null) {
                    return $enum;
                }
            }
            throw new ValidationException();
        }

        return $value;
    }
}
