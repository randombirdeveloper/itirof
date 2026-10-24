<?php

declare(strict_types=1);

namespace Tests\Integration\Extensions;

use App\Config\FileConfig;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\Locale;
use App\Extensions\ComponentDefinition;
use App\Extensions\ThemeManager;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;

final class ThemeComponentChainIntegrationTest extends TestCase
{
    private string $parentDir = '';
    private string $childDir = '';

    protected function setUp(): void
    {
        $fc = new FileConfig();
        $this->parentDir = $fc->path(FileConfig::THEMES, 'parent_comp_theme');
        $this->childDir = $fc->path(FileConfig::THEMES, 'child_comp_theme');

        $this->createParentTheme();
        $this->createChildTheme();
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->childDir);
        $this->removeDirectory($this->parentDir);
    }

    public function test_default_theme_components_are_listed_in_registry_with_localized_labels(): void
    {
        $app = new Application();
        $app->boot();

        $registry = $app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);

        $all = $registry->all();
        self::assertCount(22, $all);
        foreach (['heading', 'text', 'button', 'card', 'editorial-hero', 'story-stage', 'confession-feed', 'confession-composer', 'faq-accordion', 'sidebar-categories', 'sidebar-tags', 'sidebar-popular', 'sidebar-recent-comments', 'confession-detail-card', 'comment-thread', 'reputation-summary', 'related-confessions', 'process-steps', 'callout-banner', 'appeal-form', 'kvkk-data-matrix', 'sidebar-info-card'] as $expectedName) {
            self::assertArrayHasKey($expectedName, $all);
        }

        $card = $registry->find('card');
        self::assertInstanceOf(ComponentDefinition::class, $card);
        self::assertSame('theme.default', $card->origin);
        self::assertSame(['heading', 'text', 'button'], $card->accepts);

        $translator = $app->container()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        self::assertSame('Heading', $translator->get('theme.component.heading', locale: Locale::EN));
        self::assertSame('Başlık', $translator->get('theme.component.heading', locale: Locale::TR));
        self::assertSame('Editorial Hero Banner', $translator->get('theme.component.editorial_hero', locale: Locale::EN));
        self::assertSame('Editoryal Kahraman Alanı', $translator->get('theme.component.editorial_hero', locale: Locale::TR));
    }

    public function test_theme_manager_active_components_merges_parent_chain_with_child_precedence(): void
    {
        $app = new Application();
        $app->boot();

        $themes = $app->container()->get(ThemeManager::class);
        self::assertInstanceOf(ThemeManager::class, $themes);

        $themes->activate('child_comp_theme');

        $components = $themes->activeComponents();
        self::assertCount(3, $components);
        self::assertArrayHasKey('heading', $components);
        self::assertArrayHasKey('card', $components);
        self::assertArrayHasKey('badge', $components);

        $heading = $components['heading'];
        $card = $components['card'];
        $badge = $components['badge'];

        self::assertInstanceOf(ComponentDefinition::class, $heading);
        self::assertInstanceOf(ComponentDefinition::class, $card);
        self::assertInstanceOf(ComponentDefinition::class, $badge);

        self::assertSame('theme.child_comp_theme', $heading->origin);
        self::assertSame('components/child-heading.twig', $heading->view);
        self::assertNotNull($heading->prop('subtitle'));

        self::assertSame('theme.parent_comp_theme', $card->origin);
        self::assertSame('components/card.twig', $card->view);

        self::assertSame('theme.child_comp_theme', $badge->origin);
        self::assertTrue($badge->acceptsComponent('card'));
        self::assertStringStartsWith('child_comp_theme.', $themes->activeChainSignature());
    }

    private function createParentTheme(): void
    {
        $viewsDir = $this->parentDir . '/views/components';
        $enDir = $this->parentDir . '/resources/lang/en';
        $trDir = $this->parentDir . '/resources/lang/tr';

        foreach ([$viewsDir, $enDir, $trDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0o755, true);
            }
        }

        file_put_contents($viewsDir . '/heading.twig', "<h2>{{ props.title }}</h2>\n");
        file_put_contents($viewsDir . '/card.twig', "<div class=\"card\">{{ children }}</div>\n");

        $enLang = <<<'PHP'
<?php

declare(strict_types=1);

return [
    'theme.component.heading' => 'Heading',
    'theme.component.card' => 'Card',
    'theme.prop.title' => 'Title',
];
PHP;
        $trLang = <<<'PHP'
<?php

declare(strict_types=1);

return [
    'theme.component.heading' => 'Başlık',
    'theme.component.card' => 'Kart',
    'theme.prop.title' => 'Başlık Metni',
];
PHP;
        file_put_contents($enDir . '/theme.php', $enLang . "\n");
        file_put_contents($trDir . '/theme.php', $trLang . "\n");

        $manifest = [
            'name' => 'vendor/parent-comp-theme',
            'version' => '1.0.0',
            'type' => 'theme',
            'parent' => null,
            'views' => 'views',
            'translations' => 'resources/lang',
            'hooks_provided' => [
                'head.end', 'body.start', 'header.before', 'header.after',
                'main.before', 'main.after', 'footer.before', 'footer.after', 'body.end',
            ],
            'components' => [
                [
                    'name' => 'heading',
                    'label' => 'theme.component.heading',
                    'view' => 'components/heading.twig',
                    'props' => [
                        ['name' => 'title', 'type' => 'text', 'label' => 'theme.prop.title', 'required' => true],
                    ],
                ],
                [
                    'name' => 'card',
                    'label' => 'theme.component.card',
                    'view' => 'components/card.twig',
                    'accepts' => ['heading'],
                    'props' => [],
                ],
            ],
        ];
        file_put_contents($this->parentDir . '/theme.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function createChildTheme(): void
    {
        $viewsDir = $this->childDir . '/views/components';
        $enDir = $this->childDir . '/resources/lang/en';
        $trDir = $this->childDir . '/resources/lang/tr';

        foreach ([$viewsDir, $enDir, $trDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0o755, true);
            }
        }

        file_put_contents($viewsDir . '/child-heading.twig', "<header><h2>{{ props.title }}</h2><p>{{ props.subtitle }}</p></header>\n");
        file_put_contents($viewsDir . '/badge.twig', "<span class=\"badge\">{{ children }}</span>\n");

        $enLang = <<<'PHP'
<?php

declare(strict_types=1);

return [
    'theme.component.badge' => 'Badge',
    'theme.prop.subtitle' => 'Subtitle',
];
PHP;
        $trLang = <<<'PHP'
<?php

declare(strict_types=1);

return [
    'theme.component.badge' => 'Rozet',
    'theme.prop.subtitle' => 'Alt Başlık',
];
PHP;
        file_put_contents($enDir . '/theme.php', $enLang . "\n");
        file_put_contents($trDir . '/theme.php', $trLang . "\n");

        $manifest = [
            'name' => 'vendor/child-comp-theme',
            'version' => '1.0.0',
            'type' => 'theme',
            'parent' => 'parent_comp_theme',
            'views' => 'views',
            'translations' => 'resources/lang',
            'hooks_provided' => [
                'head.end', 'body.start', 'header.before', 'header.after',
                'main.before', 'main.after', 'footer.before', 'footer.after', 'body.end',
            ],
            'components' => [
                [
                    'name' => 'heading',
                    'label' => 'theme.component.heading',
                    'view' => 'components/child-heading.twig',
                    'props' => [
                        ['name' => 'title', 'type' => 'text', 'label' => 'theme.prop.title', 'required' => true],
                        ['name' => 'subtitle', 'type' => 'string', 'label' => 'theme.prop.subtitle'],
                    ],
                ],
                [
                    'name' => 'badge',
                    'label' => 'theme.component.badge',
                    'view' => 'components/badge.twig',
                    'accepts' => ['card'],
                    'props' => [],
                ],
            ],
        ];
        file_put_contents($this->childDir . '/theme.json', (string) json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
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
