<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$vendorAutoload = $root . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
    class_exists(\Twig\Loader\FilesystemLoader::class);
}

spl_autoload_register(static function (string $class) use ($root): void {
    if (!str_starts_with($class, 'Extensions\\')) {
        return;
    }
    $parts = explode('\\', substr($class, strlen('Extensions\\')), 2);
    if (count($parts) !== 2) {
        return;
    }
    $slug = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $parts[0]));
    $rel = str_replace('\\', '/', $parts[1]) . '.php';
    $candidate = $root . '/extensions/' . $slug . '/src/' . $rel;
    if (is_file($candidate)) {
        require_once $candidate;
    }
});

$statPatterns = [
    $root . '/config/*.php',
    $root . '/resources/lang/*/*.php',
    $root . '/themes/*/theme.json',
    $root . '/themes/*/resources/lang/*/*.php',
    $root . '/extensions/*/extension.json',
    $root . '/extensions/*/resources/lang/*/*.php',
];

foreach ($statPatterns as $pattern) {
    foreach (glob($pattern) ?: [] as $file) {
        if (is_file($file)) {
            realpath($file);
        }
    }
}

$classPatterns = [
    $root . '/app/*/*.php',
    $root . '/app/*/*/*.php',
    $root . '/app/*/*/*/*.php',
    $root . '/extensions/*/src/*.php',
    $root . '/extensions/*/src/*/*.php',
];

foreach ($classPatterns as $pattern) {
    foreach (glob($pattern) ?: [] as $file) {
        if (is_file($file)) {
            realpath($file);
            require_once $file;
        }
    }
}
