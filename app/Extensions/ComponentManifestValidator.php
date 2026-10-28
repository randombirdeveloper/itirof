<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Config\FileConfig;
use App\Contracts\TranslatorInterface;
use App\Enums\LangKey;
use App\Enums\Locale;
use App\Enums\PropType;
use App\Exceptions\ExtensionException;

final class ComponentManifestValidator
{
    private const array COMPONENT_KEYS = ['name', 'label', 'view', 'accepts', 'props'];
    private const array PROP_KEYS = ['name', 'type', 'label', 'required', 'default', 'options', 'source', 'translatable', 'max'];
    private static array $cache = [];
    private static bool $diskLoaded = false;
    private static bool $diskDirty = false;

    public function validateComponents(array $components, array $viewDirectories = [], ?TranslatorInterface $translator = null, array $knownComponentNames = [], string $origin = 'theme'): array
    {
        $useDisk = ($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? getenv('APP_ENV')) !== 'testing';
        $cacheKey = $useDisk ? hash('sha256', (string) json_encode([$components, $viewDirectories, $knownComponentNames, $origin, $translator !== null])) : '';
        if ($useDisk && ($cached = $this->fromCache($cacheKey)) !== null) {
            return $cached;
        }
        $seenNames = array_fill_keys(array_filter($knownComponentNames, static fn(mixed $k): bool => is_string($k) && $k !== ''), true);
        $declaredNames = [];
        foreach ($components as $raw) {
            if (!is_array($raw)) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID);
            }
            $this->assertAllowedKeys($raw, self::COMPONENT_KEYS);
            $name = $raw['name'] ?? null;
            if (!is_string($name) || preg_match('/^[a-z][a-z0-9_-]{0,63}$/', $name) !== 1) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'name']);
            }
            if (isset($declaredNames[$name])) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['duplicate' => $name]);
            }
            $declaredNames[$name] = true;
            $seenNames[$name] = true;
        }

        $result = array_map(fn(array $raw): ComponentDefinition => $this->validateSingleComponent($raw, $seenNames, $viewDirectories, $translator, $origin), $components);
        if ($useDisk) {
            $this->toCache($cacheKey, $result);
        }

        return $result;
    }

    private function fromCache(string $key): ?array
    {
        $file = FileConfig::resolve(FileConfig::STORAGE_CACHE, 'validated_components.json');
        if (!self::$diskLoaded) {
            self::$diskLoaded = true;
            $decoded = is_file($file) && (time() - (int) filemtime($file)) < 3600 ? json_decode((string) file_get_contents($file), true) : null;
            self::$cache = is_array($decoded) ? $decoded : [];
        }

        return isset(self::$cache[$key]) && is_array(self::$cache[$key])
            ? array_values(array_map(static fn(array $c): ComponentDefinition => ComponentDefinition::fromArray($c), array_filter(self::$cache[$key], 'is_array')))
            : null;
    }

    private function toCache(string $key, array $definitions): void
    {
        self::$cache[$key] = array_map(static fn(mixed $d): array => $d instanceof ComponentDefinition ? $d->toArray() : [], $definitions);
        if (self::$diskDirty) {
            return;
        }
        self::$diskDirty = true;
        $file = FileConfig::resolve(FileConfig::STORAGE_CACHE, 'validated_components.json');
        register_shutdown_function(static function () use ($file): void {
            if (!is_dir(dirname($file))) {
                mkdir(dirname($file), 0775, true);
            }
            file_put_contents($file, (string) json_encode(self::$cache), LOCK_EX);
        });
    }

    public function validateDefinition(ComponentDefinition $definition, array $viewDirectories = [], ?TranslatorInterface $translator = null, array $knownComponentNames = []): ComponentDefinition
    {
        $rawProps = [];
        foreach ($definition->props as $prop) {
            if ($prop instanceof PropDefinition) {
                $rawProps[] = array_filter($prop->toArray(), static fn(mixed $v, string $k): bool => $v !== null && ($k !== 'options' || $v !== []), ARRAY_FILTER_USE_BOTH);
            }
        }
        $validated = $this->validateComponents([['name' => $definition->name, 'label' => $definition->label, 'view' => $definition->view, 'accepts' => $definition->accepts, 'props' => $rawProps]], $viewDirectories, $translator, $knownComponentNames, $definition->origin);

        return ($validated[0] ?? null) instanceof ComponentDefinition ? $validated[0] : $definition;
    }

    private function validateSingleComponent(array $raw, array $knownNames, array $viewDirectories, ?TranslatorInterface $translator, string $origin): ComponentDefinition
    {
        $name = is_string($raw['name'] ?? null) ? $raw['name'] : '';
        $label = $raw['label'] ?? null;
        $view = $raw['view'] ?? null;
        if (!is_string($label) || $label === '') {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'label']);
        }
        $this->assertLabelTranslated($label, $translator);
        if (!is_string($view)) {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'view']);
        }
        $this->assertValidViewPath($view, $viewDirectories);

        return new ComponentDefinition($name, $label, $view, $this->validateAccepts($raw['accepts'] ?? [], $knownNames), $this->validateProps($raw['props'] ?? [], $translator), $origin);
    }

    private function validateAccepts(mixed $rawAccepts, array $knownNames): array
    {
        if (!is_array($rawAccepts)) {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'accepts']);
        }
        $accepts = [];
        foreach ($rawAccepts as $target) {
            if (!is_string($target) || $target === '') {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'accepts']);
            }
            if ($target !== '*' && !isset($knownNames[$target])) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['accepts' => $target]);
            }
            if (!in_array($target, $accepts, true)) {
                $accepts[] = $target;
            }
        }

        return $accepts;
    }

    private function validateProps(mixed $rawProps, ?TranslatorInterface $translator): array
    {
        if (!is_array($rawProps)) {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'props']);
        }
        $seenProps = [];
        $props = [];
        foreach ($rawProps as $rawProp) {
            if (!is_array($rawProp)) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'props']);
            }
            $this->assertAllowedKeys($rawProp, self::PROP_KEYS);
            $prop = $this->parseProp($rawProp, $translator);
            if (isset($seenProps[$prop->name])) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['prop' => $prop->name]);
            }
            $seenProps[$prop->name] = true;
            $props[] = $prop;
        }

        return $props;
    }

    private function parseProp(array $rawProp, ?TranslatorInterface $translator): PropDefinition
    {
        $name = $rawProp['name'] ?? null;
        $type = is_string($rawProp['type'] ?? null) ? PropType::tryFrom($rawProp['type']) : null;
        $label = $rawProp['label'] ?? null;
        if (!is_string($name) || preg_match('/^[a-z][a-z0-9_]{0,63}$/', $name) !== 1 || $type === null || !is_string($label) || $label === '') {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop']);
        }
        $this->assertLabelTranslated($label, $translator);
        $max = $this->parseMaxField($rawProp);
        $options = $this->parseEnumOptions($type, $rawProp['options'] ?? null);
        $default = $rawProp['default'] ?? null;
        $this->assertDefaultMatchesType($type, $default, $options, $max);

        return new PropDefinition($name, $type, $label, $this->parseBoolField($rawProp, 'required'), $default, $options, $this->parseChoiceSource($type, $rawProp['source'] ?? null), $this->parseBoolField($rawProp, 'translatable'), $max);
    }

    private function parseBoolField(array $rawProp, string $field): bool
    {
        if (!array_key_exists($field, $rawProp)) {
            return false;
        }

        return is_bool($rawProp[$field]) ? $rawProp[$field] : throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.' . $field]);
    }

    private function parseMaxField(array $rawProp): ?int
    {
        if (!array_key_exists('max', $rawProp) || $rawProp['max'] === null) {
            return null;
        }

        return (is_int($rawProp['max']) && $rawProp['max'] > 0) ? $rawProp['max'] : throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.max']);
    }

    private function parseEnumOptions(PropType $type, mixed $rawOptions): array
    {
        if ($type !== PropType::ENUM) {
            return ($rawOptions === null || $rawOptions === []) ? [] : throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.options']);
        }
        if (!is_array($rawOptions) || $rawOptions === []) {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.options']);
        }
        $options = [];
        foreach ($rawOptions as $opt) {
            if (!is_string($opt) || $opt === '' || in_array($opt, $options, true)) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.options']);
            }
            $options[] = $opt;
        }

        return $options;
    }

    private function parseChoiceSource(PropType $type, mixed $rawSource): ?string
    {
        if ($type !== PropType::CHOICE) {
            return $rawSource === null ? null : throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.source']);
        }

        return (is_string($rawSource) && preg_match('/^[a-z0-9._-]{1,64}$/', $rawSource) === 1) ? $rawSource : throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.source']);
    }

    private function assertDefaultMatchesType(PropType $type, mixed $default, array $options, ?int $max): void
    {
        if ($default === null) {
            return;
        }
        $valid = match ($type) {
            PropType::STRING, PropType::TEXT, PropType::CHOICE => is_string($default) && ($max === null || mb_strlen($default) <= $max),
            PropType::URL => is_string($default) && $this->isValidUrlOrPath($default) && ($max === null || mb_strlen($default) <= $max),
            PropType::INT => is_int($default) && ($max === null || $default <= $max),
            PropType::BOOL => is_bool($default),
            PropType::ENUM => is_string($default) && in_array($default, $options, true),
        };
        if (!$valid) {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'prop.default']);
        }
    }

    private function isValidUrlOrPath(string $value): bool
    {
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $value) === 1) {
            return false;
        }
        if (preg_match('/^#[a-zA-Z0-9_-]*$/', $value) === 1 || (str_starts_with($value, '/') && preg_match('#^/[\s/\\\\]#', $value) !== 1)) {
            return true;
        }
        $parts = parse_url($value);

        return is_array($parts) && !isset($parts['user'], $parts['pass'])
            && (str_starts_with($value, 'https://') || str_starts_with($value, 'http://'))
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    private function assertValidViewPath(string $view, array $viewDirectories): void
    {
        if ($view === '' || !str_ends_with($view, '.twig') || str_contains($view, "\0") || str_contains($view, '..') || str_starts_with($view, '/') || str_starts_with($view, '\\')) {
            throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['view' => $view]);
        }
        if ($viewDirectories === []) {
            return;
        }
        foreach ($viewDirectories as $dir) {
            if (!is_string($dir) || !is_file($dir . '/' . $view)) {
                continue;
            }
            $realDir = realpath($dir);
            $realFile = realpath($dir . '/' . $view);
            if (is_string($realDir) && is_string($realFile) && str_starts_with($realFile, $realDir . DIRECTORY_SEPARATOR)) {
                return;
            }
        }
        throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['view' => $view]);
    }

    private function assertLabelTranslated(string $label, ?TranslatorInterface $translator): void
    {
        if ($translator === null) {
            return;
        }
        foreach (Locale::cases() as $locale) {
            if (!$translator->has($label, $locale)) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['label' => $label, 'locale' => $locale->value]);
            }
        }
    }

    private function assertAllowedKeys(array $data, array $allowed): void
    {
        foreach (array_keys($data) as $key) {
            if (!is_string($key) || !in_array($key, $allowed, true)) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['key' => (string) $key]);
            }
        }
    }
}
