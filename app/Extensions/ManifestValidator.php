<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\PermissionKey;
use App\Exceptions\ExtensionException;

final readonly class ManifestValidator
{
    private const array EXTENSION_KEYS = [
        'name',
        'version',
        'description_key',
        'type',
        'scope',
        'namespace',
        'provider',
        'requires',
        'dependencies',
        'permissions',
        'hooks',
        'migrations',
        'routes',
        'middleware',
        'assets',
        'translations',
        'views',
        'components',
        'integrity',
    ];

    private const array THEME_KEYS = [
        'name',
        'version',
        'type',
        'parent',
        'views',
        'assets',
        'translations',
        'hooks_provided',
        'components',
    ];

    private const array REQUIRED_THEME_HOOKS = [
        HookName::HEAD_END,
        HookName::BODY_START,
        HookName::HEADER_BEFORE,
        HookName::HEADER_AFTER,
        HookName::MAIN_BEFORE,
        HookName::MAIN_AFTER,
        HookName::FOOTER_BEFORE,
        HookName::FOOTER_AFTER,
        HookName::BODY_END,
    ];

    public function __construct(
        private ComponentManifestValidator $componentValidator = new ComponentManifestValidator(),
    ) {}

    public function validateExtension(array $manifest): void
    {
        $this->assertAllowedKeys($manifest, self::EXTENSION_KEYS);

        $type = $manifest['type'] ?? null;
        $name = $manifest['name'] ?? null;
        $version = $manifest['version'] ?? null;
        $namespace = $manifest['namespace'] ?? null;
        $provider = $manifest['provider'] ?? null;

        if ($type !== 'extension' || !is_string($name) || !is_string($version) || !is_string($namespace) || !is_string($provider)) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID);
        }

        if (isset($manifest['scope']) && (!is_string($manifest['scope']) || !in_array($manifest['scope'], ['platform', 'site'], true))) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'scope']);
        }

        if (preg_match('/^[a-z0-9_-]+(\/[a-z0-9_-]+)?$/', $name) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'name']);
        }

        if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'version']);
        }

        if (preg_match('/^Extensions\\\\[A-Za-z][A-Za-z0-9_\\\\]*$/', $namespace) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'namespace']);
        }

        if (!str_starts_with($provider, $namespace . '\\')) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'provider']);
        }

        $this->validatePermissionsAndClasses($manifest, $namespace);

        foreach (['migrations', 'routes', 'translations', 'views'] as $pathField) {
            if (isset($manifest[$pathField])) {
                if (!is_string($manifest[$pathField])) {
                    throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => $pathField]);
                }
                $this->assertSafeRelativePath($manifest[$pathField]);
            }
        }

        $this->validateAssets($manifest);

        if (array_key_exists('components', $manifest)) {
            if (!is_array($manifest['components'])) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'components']);
            }
            $this->componentValidator->validateComponents(
                $manifest['components'],
                origin: $namespace,
            );
        }
    }

    public function validateTheme(
        array $manifest,
        array $viewDirectories = [],
        ?\App\Contracts\TranslatorInterface $translator = null,
        array $knownComponentNames = [],
    ): void {
        $this->assertAllowedKeys($manifest, self::THEME_KEYS);

        $type = $manifest['type'] ?? null;
        $name = $manifest['name'] ?? null;
        $version = $manifest['version'] ?? null;
        $hooksProvided = $manifest['hooks_provided'] ?? null;

        if ($type !== 'theme' || !is_string($name) || !is_string($version) || !is_array($hooksProvided)) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID);
        }

        if (preg_match('/^[a-z0-9_-]+(\/[a-z0-9_-]+)?$/', $name) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'name']);
        }

        if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'version']);
        }

        foreach (['views', 'translations'] as $pathField) {
            if (isset($manifest[$pathField])) {
                if (!is_string($manifest[$pathField])) {
                    throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => $pathField]);
                }
                $this->assertSafeRelativePath($manifest[$pathField]);
            }
        }

        $this->validateAssets($manifest);

        $providedStrings = array_filter($hooksProvided, 'is_string');
        foreach (self::REQUIRED_THEME_HOOKS as $requiredHook) {
            if (!in_array($requiredHook->value, $providedStrings, true)) {
                throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['hook' => $requiredHook->value]);
            }
        }

        if (array_key_exists('components', $manifest)) {
            if (!is_array($manifest['components'])) {
                throw new ExtensionException(LangKey::ERROR_COMPONENT_INVALID, parameters: ['field' => 'components']);
            }
            $this->componentValidator->validateComponents(
                $manifest['components'],
                $viewDirectories,
                $translator,
                $knownComponentNames,
            );
        }
    }

    public function verifyPackageIntegrity(
        string $payload,
        string $expectedSha256,
        string $signature,
        string $signingKey,
    ): void {
        if ($expectedSha256 === '' || $signature === '' || $signingKey === '') {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INTEGRITY);
        }

        $actualHash = hash('sha256', $payload);
        if (!hash_equals(strtolower($expectedSha256), strtolower($actualHash))) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INTEGRITY);
        }

        $expectedSig = hash_hmac('sha256', $payload, $signingKey);
        if (!hash_equals(strtolower($expectedSig), strtolower($signature))) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INTEGRITY);
        }
    }

    private function assertAllowedKeys(array $manifest, array $allowed): void
    {
        foreach (array_keys($manifest) as $key) {
            if (!is_string($key) || !in_array($key, $allowed, true)) {
                throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['key' => (string) $key]);
            }
        }
    }

    private function validatePermissionsAndClasses(array $manifest, string $namespace): void
    {
        $corePerms = array_map(static fn(PermissionKey $k): string => $k->value, PermissionKey::cases());
        foreach (is_array($manifest['permissions'] ?? null) ? $manifest['permissions'] : [] as $perm) {
            if (!is_string($perm) || in_array($perm, $corePerms, true)) {
                throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'permissions']);
            }
        }
        foreach (is_array($manifest['middleware'] ?? null) ? $manifest['middleware'] : [] as $mwClass) {
            if (!is_string($mwClass) || !str_starts_with($mwClass, $namespace . '\\')) {
                throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'middleware']);
            }
        }
        if (isset($manifest['hooks']) && is_array($manifest['hooks'])) {
            foreach (['actions', 'filters'] as $hookGroup) {
                foreach (is_array($manifest['hooks'][$hookGroup] ?? null) ? $manifest['hooks'][$hookGroup] : [] as $listeners) {
                    foreach (is_array($listeners) ? $listeners : [] as $listener) {
                        $class = is_string($listener) ? $listener : (is_array($listener) && is_string($listener['class'] ?? null) ? $listener['class'] : '');
                        if ($class === '' || !str_starts_with($class, $namespace . '\\')) {
                            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['field' => 'hooks']);
                        }
                    }
                }
            }
        }
    }

    private function validateAssets(array $manifest): void
    {
        if (!isset($manifest['assets']) || !is_array($manifest['assets'])) {
            return;
        }
        foreach (['css', 'js'] as $group) {
            foreach (is_array($manifest['assets'][$group] ?? null) ? $manifest['assets'][$group] : [] as $item) {
                if (!is_string($item)) {
                    throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID);
                }
                $this->assertSafeRelativePath($item);
            }
        }
    }

    private function assertSafeRelativePath(string $path): void
    {
        if (
            $path === ''
            || str_contains($path, "\0")
            || str_contains($path, '..')
            || str_starts_with($path, '/')
            || str_starts_with($path, '\\')
        ) {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID, parameters: ['path' => $path]);
        }
    }
}
