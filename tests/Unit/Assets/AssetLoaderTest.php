<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use App\Assets\AssetLoader;
use App\Exceptions\ConfigException;
use PHPUnit\Framework\TestCase;

final class AssetLoaderTest extends TestCase
{
    public function testDependencyOrderSriVersioningNonceAndConditionalLoading(): void
    {
        $loader = new AssetLoader();

        $loader->registerStyle(
            handle: 'extension-badge',
            path: 'example.css',
            dependencies: ['theme-base'],
            version: '1.2.0',
            condition: 'page.home',
            extensionNamespace: 'Extensions\\Example',
        );

        $loader->registerStyle(
            handle: 'theme-base',
            path: 'app.css',
            dependencies: ['core-reset'],
        );

        $loader->registerStyle(
            handle: 'core-reset',
            path: 'reset.css',
            version: '1.0.0',
        );

        $stylesWithoutCondition = $loader->renderStyles('nonce123');
        self::assertStringContainsString('/assets/dist/reset.css?v=1.0.0', $stylesWithoutCondition);
        self::assertStringContainsString('/assets/dist/app.css?v=', $stylesWithoutCondition);
        self::assertStringContainsString('integrity="sha384-', $stylesWithoutCondition);
        self::assertStringContainsString('nonce="nonce123"', $stylesWithoutCondition);
        self::assertStringNotContainsString('example.css', $stylesWithoutCondition);

        $resetPos = strpos($stylesWithoutCondition, 'reset.css');
        $appPos = strpos($stylesWithoutCondition, 'app.css');
        self::assertIsInt($resetPos);
        self::assertIsInt($appPos);
        self::assertLessThan($appPos, $resetPos);

        $loader->enableCondition('page.home');
        $stylesWithCondition = $loader->renderStyles();
        self::assertStringContainsString('/assets/dist/example.css?v=1.2.0', $stylesWithCondition);

        $loader->removeByExtension('Extensions\\Example');
        self::assertStringNotContainsString('example.css', $loader->renderStyles());
    }

    public function testScriptAttributesAndCircularDependencyDetection(): void
    {
        $loader = new AssetLoader();

        $loader->registerScript(
            handle: 'app-loader',
            path: 'loader.js',
            defer: true,
            async: false,
        );

        $scriptsHtml = $loader->renderScripts('cspnonce');
        self::assertStringContainsString('src="/assets/dist/loader.js?v=', $scriptsHtml);
        self::assertStringContainsString('defer', $scriptsHtml);
        self::assertStringContainsString('integrity="sha384-', $scriptsHtml);
        self::assertStringContainsString('nonce="cspnonce"', $scriptsHtml);

        $circular = new AssetLoader();
        $circular->registerScript('a', 'a.js', ['b']);
        $circular->registerScript('b', 'b.js', ['a']);

        $this->expectException(ConfigException::class);
        $circular->renderScripts();
    }

    public function testThemeManagerRegistersAssetsAndTwigRendersAssetFunctions(): void
    {
        $app = new \App\Kernel\Application();
        $app->boot();

        $assets = $app->container()->get(\App\Contracts\AssetLoaderInterface::class);
        self::assertInstanceOf(\App\Contracts\AssetLoaderInterface::class, $assets);

        $styles = $assets->renderStyles('nonce-test');
        $scripts = $assets->renderScripts('nonce-test');

        self::assertStringContainsString('/assets/dist/css/tokens.css?v=', $styles);
        self::assertStringContainsString('/assets/dist/css/icons.css?v=', $styles);
        self::assertStringContainsString('/assets/dist/theme.css?v=', $styles);
        self::assertStringContainsString('integrity="sha384-', $styles);
        self::assertStringContainsString('nonce="nonce-test"', $styles);
        self::assertStringContainsString('/assets/dist/modules/ThemeToggle.js?v=', $scripts);
        self::assertStringContainsString('/assets/dist/modules/StoryCarousel.js?v=', $scripts);
        self::assertStringContainsString('/assets/dist/theme.js?v=', $scripts);
        self::assertStringContainsString('integrity="sha384-', $scripts);
        self::assertStringContainsString('nonce="nonce-test"', $scripts);
    }
}
