<?php

declare(strict_types=1);

namespace Tests\Unit\Extensions;

use App\Cache\FileCache;
use App\Config\ConfigRepository;
use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Enums\CacheKey;
use App\Enums\LogChannel;
use App\Enums\PropType;
use App\Extensions\ComponentDefinition;
use App\Extensions\ComponentManifestValidator;
use App\Extensions\ManifestValidator;
use App\Extensions\PropDefinition;
use App\Extensions\ThemeComponentRegistry;
use App\Extensions\ThemeManager;
use App\I18n\Translator;
use App\Logging\Logger;
use App\Logging\LoggerFactory;
use App\View\TwigRenderer;
use PHPUnit\Framework\TestCase;

final class ThemeComponentRegistryTest extends TestCase
{
    private string $tempBase = '';

    protected function setUp(): void
    {
        $this->tempBase = sys_get_temp_dir() . '/itrfprj_comp_reg_' . bin2hex(random_bytes(6));
        mkdir($this->tempBase . '/themes', 0775, true);
        mkdir($this->tempBase . '/storage/cache/store', 0775, true);
        mkdir($this->tempBase . '/resources/views', 0775, true);
        mkdir($this->tempBase . '/resources/lang/en', 0775, true);
        mkdir($this->tempBase . '/resources/lang/tr', 0775, true);
        file_put_contents($this->tempBase . '/resources/lang/en/messages.php', "<?php\n\ndeclare(strict_types=1);\n\nreturn [];\n");
        file_put_contents($this->tempBase . '/resources/lang/tr/messages.php', "<?php\n\ndeclare(strict_types=1);\n\nreturn [];\n");
    }

    protected function tearDown(): void
    {
        if ($this->tempBase !== '' && is_dir($this->tempBase)) {
            $this->removeDirectory($this->tempBase);
        }
    }

    public function testThemeWinsOverExtensionCollisionLogsWarningAndRebuildFollowsThemeSwitchAndCache(): void
    {
        $this->createTheme('theme_a', [
            [
                'name' => 'hero',
                'label' => 'theme.component.hero',
                'view' => 'components/hero.twig',
                'accepts' => [],
                'props' => [
                    ['name' => 'title', 'type' => 'text', 'label' => 'theme.prop.title', 'required' => true],
                ],
            ],
        ], ['components/hero.twig' => '<section class="theme-a-hero">{{ props.title }}</section>']);

        $this->createTheme('theme_b', [
            [
                'name' => 'banner',
                'label' => 'theme.component.banner',
                'view' => 'components/banner.twig',
                'accepts' => [],
                'props' => [
                    ['name' => 'headline', 'type' => 'string', 'label' => 'theme.prop.headline', 'required' => true],
                ],
            ],
        ], ['components/banner.twig' => '<div class="theme-b-banner">{{ props.headline }}</div>']);

        $fileConfig = new FileConfig($this->tempBase);
        $fileLoader = new FileLoader($fileConfig);
        $loggerFactory = new LoggerFactory($fileConfig, $fileLoader, false);
        $translator = new Translator(new ConfigRepository(), $fileConfig, $fileLoader, $loggerFactory);
        $validator = new ComponentManifestValidator();
        $manifestValidator = new ManifestValidator($validator);
        $twig = new TwigRenderer(new ConfigRepository(), $fileConfig, $translator);
        $themes = new ThemeManager($fileConfig, $fileLoader, $manifestValidator, $twig, $translator, $validator);
        $cache = new FileCache($fileConfig);

        $themes->activate('theme_a');

        $registry = new ThemeComponentRegistry($themes, $cache, $validator, null, $loggerFactory);

        $extHero = new ComponentDefinition(
            name: 'hero',
            label: 'ext.component.hero',
            view: 'components/ext_hero.twig',
            accepts: [],
            props: [new PropDefinition('subtitle', PropType::STRING, 'ext.prop.subtitle')],
            origin: 'Extensions\\Custom\\',
        );
        $extWidget = new ComponentDefinition(
            name: 'widget',
            label: 'ext.component.widget',
            view: 'components/widget.twig',
            accepts: ['hero'],
            props: [new PropDefinition('count', PropType::INT, 'ext.prop.count', default: 3)],
            origin: 'Extensions\\Custom\\',
        );

        $registry->registerExtension('Extensions\\Custom\\', $extHero);
        $registry->registerExtension('Extensions\\Custom\\', $extWidget);

        $allOnThemeA = $registry->all();
        self::assertSame(['hero', 'widget'], array_keys($allOnThemeA));
        $heroDef = $registry->find('hero');
        self::assertInstanceOf(ComponentDefinition::class, $heroDef);
        self::assertSame('theme.theme_a', $heroDef->origin);
        self::assertSame('components/hero.twig', $heroDef->view);

        $extLogger = $loggerFactory->channel(LogChannel::EXTENSION);
        self::assertInstanceOf(Logger::class, $extLogger);
        $records = $extLogger->records();
        self::assertNotEmpty($records);
        $lastRecord = end($records);
        self::assertIsArray($lastRecord);
        self::assertSame('warning', $lastRecord['level'] ?? null);
        $context = $lastRecord['context'] ?? null;
        self::assertIsArray($context);
        self::assertSame('hero', $context['component'] ?? null);
        self::assertSame('theme.theme_a', $context['winner_origin'] ?? null);
        self::assertSame('Extensions\\Custom\\', $context['rejected_origin'] ?? null);

        $sigA = $registry->cacheIdentifier();
        self::assertStringStartsWith('theme_a.', $sigA);
        $cachedA = $cache->getScoped(CacheKey::COMPONENTS, $sigA);
        self::assertIsArray($cachedA);
        self::assertArrayHasKey('hero', $cachedA);
        self::assertArrayHasKey('widget', $cachedA);

        $themes->activate('theme_b');

        $allOnThemeB = $registry->all();
        self::assertSame(['banner', 'hero', 'widget'], array_keys($allOnThemeB));
        $heroOnThemeB = $registry->find('hero');
        self::assertInstanceOf(ComponentDefinition::class, $heroOnThemeB);
        self::assertSame('Extensions\\Custom\\', $heroOnThemeB->origin);
        $bannerOnThemeB = $registry->find('banner');
        self::assertInstanceOf(ComponentDefinition::class, $bannerOnThemeB);
        self::assertSame('theme.theme_b', $bannerOnThemeB->origin);

        $sigB = $registry->cacheIdentifier();
        self::assertStringStartsWith('theme_b.', $sigB);
        self::assertNotSame($sigA, $sigB);

        $freshRegistryFromCache = new ThemeComponentRegistry($themes, $cache, $validator, null, $loggerFactory);
        self::assertSame(['banner'], array_keys($freshRegistryFromCache->all()));

        $registry->removeByExtension('Extensions\\Custom\\');
        self::assertSame(['banner'], array_keys($registry->all()));
        self::assertNull($registry->find('widget'));
    }

    public function testPropOptionsSourceDirectAndContainerTaggedLookupAndDetachCleanup(): void
    {
        $container = new \App\Kernel\Container();
        $taggedSource = new class implements \App\Contracts\PropOptionsSourceInterface {
            public function key(): string
            {
                return 'menu.slugs';
            }

            public function options(): array
            {
                return ['main' => 'Main Menu', 'footer' => 'Footer Menu'];
            }
        };

        $container->instance('ext.menu.options', $taggedSource);
        $container->tag(\App\Contracts\PropOptionsSourceInterface::class, ['ext.menu.options']);

        $registry = new ThemeComponentRegistry(container: $container);
        self::assertSame($taggedSource, $registry->findOptionsSource('menu.slugs'));
        self::assertSame(['main' => 'Main Menu', 'footer' => 'Footer Menu'], $registry->optionsFor('menu.slugs'));
        self::assertNull($registry->findOptionsSource('unknown.source'));
        self::assertSame([], $registry->optionsFor('unknown.source'));

        $directSource = new class implements \App\Contracts\PropOptionsSourceInterface {
            public function key(): string
            {
                return 'custom.items';
            }

            public function options(): array
            {
                return ['alpha' => 'Alpha', 'beta' => 'Beta'];
            }
        };

        $registry->registerOptionsSource('Extensions\\Custom\\', $directSource);
        self::assertSame(['alpha' => 'Alpha', 'beta' => 'Beta'], $registry->optionsFor('custom.items'));

        $registry->removeByExtension('Extensions\\Custom\\');
        self::assertNull($registry->findOptionsSource('custom.items'));
        self::assertSame([], $registry->optionsFor('custom.items'));
    }

    private function createTheme(string $slug, array $components, array $views): void
    {
        $root = $this->tempBase . '/themes/' . $slug;
        mkdir($root . '/views/components', 0775, true);
        mkdir($root . '/resources/lang/en', 0775, true);
        mkdir($root . '/resources/lang/tr', 0775, true);

        foreach ($views as $relPath => $content) {
            file_put_contents($root . '/views/' . $relPath, $content);
        }

        $manifest = [
            'name' => 'vendor/' . str_replace('_', '-', $slug),
            'version' => '1.0.0',
            'type' => 'theme',
            'parent' => null,
            'views' => 'views',
            'assets' => ['css' => [], 'js' => []],
            'translations' => 'resources/lang',
            'hooks_provided' => [
                'head.end', 'body.start', 'header.before', 'header.after',
                'main.before', 'main.after', 'sidebar.before', 'sidebar.after',
                'footer.before', 'footer.after', 'body.end',
            ],
            'components' => $components,
        ];
        file_put_contents($root . '/theme.json', (string) json_encode($manifest, JSON_PRETTY_PRINT));

        $keys = [
            'component' => [
                'hero' => 'Hero',
                'banner' => 'Banner',
            ],
            'prop' => [
                'title' => 'Title',
                'headline' => 'Headline',
            ],
        ];
        $php = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($keys, true) . ";\n";
        file_put_contents($root . '/resources/lang/en/theme.php', $php);
        file_put_contents($root . '/resources/lang/tr/theme.php', $php);
    }

    private function removeDirectory(string $dir): void
    {
        $entries = scandir($dir);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
