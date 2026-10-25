<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'Extensions\\')) {
        return;
    }

    $parts = explode('\\', substr($class, strlen('Extensions\\')));
    $extSegment = $parts[0];
    if ($extSegment === '') {
        return;
    }

    $slug = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $extSegment));
    $extRoot = dirname(__DIR__) . '/extensions/' . $slug;
    if (!is_dir($extRoot)) {
        return;
    }

    if (($parts[1] ?? '') === 'Tests') {
        $relative = implode('/', array_slice($parts, 2)) . '.php';
        $file = $extRoot . '/tests/' . $relative;
    } else {
        $relative = implode('/', array_slice($parts, 1)) . '.php';
        $file = $extRoot . '/src/' . $relative;
    }

    if (is_file($file)) {
        require_once $file;
    }
});
