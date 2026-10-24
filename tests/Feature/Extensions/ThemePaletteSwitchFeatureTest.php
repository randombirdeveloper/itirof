<?php

declare(strict_types=1);

namespace Tests\Feature\Extensions;

use App\Config\FileConfig;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Enums\PropType;
use App\Extensions\ComponentDefinition;
use App\Extensions\ExtensionRegistrar;
use App\Extensions\PropDefinition;
use App\Extensions\ThemeManager;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class ThemePaletteSwitchFeatureTest extends TestCase
{
    private string $alphaTarget = '';
    private string $betaTarget = '';

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $fixturesRoot = $fc->path(FileConfig::TESTS, 'Fixtures/themes');
        $this->alphaTarget = $fc->path(FileConfig::THEMES, 'alpha');
        $this->betaTarget = $fc->path(FileConfig::THEMES, 'beta');

        $this->copyDirectory($fixturesRoot . '/alpha', $this->alphaTarget);
        $this->copyDirectory($fixturesRoot . '/beta', $this->betaTarget);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->alphaTarget);
        $this->removeDirectory($this->betaTarget);
    }

    public function test_switching_between_alpha_and_beta_fixture_themes_updates_palette_and_detach_unloads_extension_components(): void
    {
        $app = new Application();
        $app->boot();

        $themes = $app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);

        $registry = $app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);

        $registrar = $app->container()->get(ExtensionRegistrar::class);
        self::assertInstanceOf(ExtensionRegistrar::class, $registrar);

        $themes->activate('alpha');
        self::assertSame(['alpha_cta', 'alpha_hero'], array_keys($registry->all()));
        $alphaHero = $registry->find('alpha_hero');
        self::assertInstanceOf(ComponentDefinition::class, $alphaHero);
        self::assertSame(['alpha_cta'], $alphaHero->accepts);

        $exampleManifest = $registrar->loadManifest('example');
        $registrar->attach('example', $exampleManifest);
        $registry->registerExtension(
            'Extensions\\Example',
            new ComponentDefinition(
                name: 'example_badge',
                label: 'ext.example.title',
                view: 'badge.twig',
                accepts: [],
                props: [new PropDefinition('text', PropType::STRING, 'ext.example.title')],
                origin: 'Extensions\\Example',
            ),
        );

        self::assertSame(['alpha_cta', 'alpha_hero', 'example_badge'], array_keys($registry->all()));

        $themes->activate('beta');
        self::assertSame(['beta_feature', 'beta_callout', 'example_badge'], array_keys($registry->all()));
        $betaCallout = $registry->find('beta_callout');
        self::assertInstanceOf(ComponentDefinition::class, $betaCallout);
        self::assertSame(['beta_feature'], $betaCallout->accepts);

        $registrar->detach('example', $exampleManifest);
        self::assertSame(['beta_feature', 'beta_callout'], array_keys($registry->all()));
        self::assertNull($registry->find('example_badge'));
    }

    public function test_core_contains_no_pagebuilder_or_menu_domain_specific_identifiers(): void
    {
        $appRoot = FileConfig::resolve(FileConfig::APP);
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appRoot));

        foreach ($iterator as $item) {
            if (!$item instanceof SplFileInfo || !$item->isFile() || !str_ends_with($item->getPathname(), '.php')) {
                continue;
            }
            $code = (string) file_get_contents($item->getPathname());
            self::assertDoesNotMatchRegularExpression('/\b(?:pagebuilder|pb_layouts|pb_layout_versions|menu_items|menu_item_translations)\b/i', $code, $item->getPathname());
        }
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (!is_dir($destination)) {
            mkdir($destination, 0o755, true);
        }
        $entries = scandir($source);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $srcPath = $source . '/' . $entry;
            $dstPath = $destination . '/' . $entry;
            if (is_dir($srcPath)) {
                $this->copyDirectory($srcPath, $dstPath);
            } elseif (is_file($srcPath)) {
                copy($srcPath, $dstPath);
            }
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $entries = scandir($dir);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } elseif (is_file($path)) {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
