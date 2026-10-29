<?php

declare(strict_types=1);

$vendorAutoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
}

$coreFiles = [
    dirname(__DIR__, 2) . '/app/Config/FileConfig.php',
    dirname(__DIR__, 2) . '/app/Enums/ConfigKey.php',
    dirname(__DIR__, 2) . '/app/Enums/HttpStatus.php',
    dirname(__DIR__, 2) . '/app/Enums/RouteName.php',
    dirname(__DIR__, 2) . '/app/Enums/Locale.php',
    dirname(__DIR__, 2) . '/app/Enums/ViewName.php',
    dirname(__DIR__, 2) . '/app/Kernel/Application.php',
    dirname(__DIR__, 2) . '/app/Kernel/Container.php',
    dirname(__DIR__, 2) . '/app/Http/Message/Response.php',
    dirname(__DIR__, 2) . '/app/Http/Message/ServerRequest.php',
    dirname(__DIR__, 2) . '/app/Http/Message/Stream.php',
    dirname(__DIR__, 2) . '/app/Http/Message/Uri.php',
    dirname(__DIR__, 2) . '/app/Http/Routing/Router.php',
    dirname(__DIR__, 2) . '/app/Http/Routing/RouteMatch.php',
    dirname(__DIR__, 2) . '/app/Assets/AssetLoader.php',
    dirname(__DIR__, 2) . '/app/Hooks/HookDispatcher.php',
    dirname(__DIR__, 2) . '/app/Database/ConnectionManager.php',
    dirname(__DIR__, 2) . '/app/Database/QueryBuilder.php',
    dirname(__DIR__, 2) . '/app/Support/HtmlMinifier.php',
];

foreach ($coreFiles as $file) {
    if (is_file($file)) {
        opcache_compile_file($file);
    }
}
