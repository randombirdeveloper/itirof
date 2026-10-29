<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use App\Assets\AssetLoader;
use App\Config\FileConfig;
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
        self::assertStringContainsString('href="' . FileConfig::ASSETS_URL . '/reset.css?v=1.0.0"', $stylesWithoutCondition);
        self::assertStringContainsString('href="' . FileConfig::ASSETS_URL . '/app.css?v=', $stylesWithoutCondition);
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
        self::assertStringContainsString('href="' . FileConfig::ASSETS_URL . '/example.css?v=1.2.0"', $stylesWithCondition);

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
        self::assertStringContainsString('src="' . FileConfig::ASSETS_URL . '/loader.js?v=', $scriptsHtml);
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

        self::assertStringContainsString('href="' . FileConfig::ASSETS_URL . '/css/tokens.css?v=', $styles);
        self::assertStringContainsString('href="' . FileConfig::ASSETS_URL . '/css/icons.css?v=', $styles);
        self::assertStringContainsString('href="' . FileConfig::ASSETS_URL . '/theme.css?v=', $styles);
        self::assertStringContainsString('integrity="sha384-', $styles);
        self::assertStringContainsString('nonce="nonce-test"', $styles);
        self::assertStringContainsString('src="' . FileConfig::ASSETS_URL . '/modules/ThemeToggle.js?v=', $scripts);
        self::assertStringContainsString('src="' . FileConfig::ASSETS_URL . '/modules/WidgetTabs.js?v=', $scripts);
        self::assertStringContainsString('src="' . FileConfig::ASSETS_URL . '/theme.js?v=', $scripts);
        self::assertStringContainsString('integrity="sha384-', $scripts);
        self::assertStringContainsString('nonce="nonce-test"', $scripts);
    }

    public function testDigestCacheReadsAssetOnceAndResolvesActiveThemeFirst(): void
    {
        $inner = new \App\Config\FileLoader();
        $countingLoader = new class ($inner) implements \App\Contracts\FileLoaderInterface {
            private int $readCount = 0;

            public function __construct(
                private readonly \App\Contracts\FileLoaderInterface $delegate,
            ) {}

            public function reads(string $stage): int
            {
                return $stage !== '' ? $this->readCount : 0;
            }

            public function resolveSafePath(string $path, bool $mustExist = true): string
            {
                return $this->delegate->resolveSafePath($path, $mustExist);
            }

            public function exists(string $path): bool
            {
                return $this->delegate->exists($path);
            }

            public function readFile(string $path): string
            {
                ++$this->readCount;

                return $this->delegate->readFile($path);
            }

            public function writeFile(string $path, string $content): void
            {
                $this->delegate->writeFile($path, $content);
            }

            public function appendFile(string $path, string $content): void
            {
                $this->delegate->appendFile($path, $content);
            }

            public function loadPhpArray(string $path): array
            {
                return $this->delegate->loadPhpArray($path);
            }

            public function loadPhpValue(string $path): mixed
            {
                return $this->delegate->loadPhpValue($path);
            }

            public function loadJson(string $path): array
            {
                return $this->delegate->loadJson($path);
            }
        };

        $ref = new \ReflectionProperty(AssetLoader::class, 'digestCache');
        $ref->setValue(null, []);

        $loader = new AssetLoader(fileLoader: $countingLoader);
        $loader->registerStyle('admin-ocean', 'css/admin-ocean.css');
        $html = $loader->renderStyles();

        self::assertStringContainsString('css/admin-ocean.css?v=', $html);
        self::assertStringContainsString('integrity="sha384-', $html);
        self::assertSame(1, $countingLoader->reads('initial'));

        $secondLoader = new AssetLoader(fileLoader: $countingLoader);
        $secondLoader->registerStyle('admin-ocean', 'css/admin-ocean.css');
        $secondLoader->renderStyles();
        self::assertSame(1, $countingLoader->reads('cached'));
    }

    public function testPreloadRegistrationAndRendering(): void
    {
        $loader = new AssetLoader();
        $loader->registerPreload('webfonts/fa-solid-900.woff2', 'font', 'font/woff2', true);
        $loader->registerPreload('loader.js', 'script');

        $html = $loader->renderPreloads('test-nonce-99');
        self::assertStringContainsString('rel="preload"', $html);
        self::assertStringContainsString('as="font"', $html);
        self::assertStringContainsString('type="font/woff2"', $html);
        self::assertStringContainsString('crossorigin="anonymous"', $html);
        self::assertStringContainsString('rel="modulepreload"', $html);
        self::assertStringContainsString('nonce="test-nonce-99"', $html);
    }

    public function testAssetBundlerMinifiesCssAndJs(): void
    {
        $bundler = new \App\Assets\AssetBundler();
        $css = "/* Comment */\n.header { color: red; \n margin: 0px; }";
        $minCss = $bundler->minifyCss($css);
        self::assertStringNotContainsString('Comment', $minCss);
        self::assertSame('.header{color:red;margin:0px}', $minCss);

        $js = "// single comment\n/* multi\ncomment */\nconst a = 1;\n\nconst b = 2;";
        $minJs = $bundler->minifyJs($js);
        self::assertStringNotContainsString('comment', $minJs);
        self::assertStringContainsString('const a = 1;', $minJs);
        self::assertStringContainsString('const b = 2;', $minJs);
    }
}
