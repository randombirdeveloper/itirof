<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Unit;

use App\Config\FileConfig;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Contracts\ViewRendererInterface;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Enums\PropType;
use App\Extensions\ComponentDefinition;
use App\Extensions\ExtensionManager;
use App\Extensions\PropDefinition;
use App\Kernel\Application;
use Extensions\Pagebuilder\Enums\PagebuilderPrimitive;
use Extensions\Pagebuilder\Services\PagebuilderPrimitives;
use PHPUnit\Framework\TestCase;

final class PagebuilderPrimitivesTest extends TestCase
{
    public function test_primitives_have_enum_only_props_whitelist_classes_and_register_in_boot(): void
    {
        $primitives = new PagebuilderPrimitives();
        $defs = $primitives->definitions();

        self::assertCount(4, $defs);
        foreach (PagebuilderPrimitive::cases() as $primitive) {
            self::assertArrayHasKey($primitive->value, $defs);
            $def = $defs[$primitive->value];
            self::assertInstanceOf(ComponentDefinition::class, $def);
            self::assertNotEmpty($def->props);
            foreach ($def->props as $prop) {
                self::assertInstanceOf(PropDefinition::class, $prop);
                self::assertSame(PropType::ENUM, $prop->type);
                self::assertNotEmpty($prop->options);
            }
        }

        self::assertSame('pb-container-wide', PagebuilderPrimitives::widthClass('wide'));
        self::assertSame('pb-container-normal', PagebuilderPrimitives::widthClass('><script>'));
        self::assertSame('pb-gap-lg', PagebuilderPrimitives::gapClass('lg'));
        self::assertSame('pb-gap-md', PagebuilderPrimitives::gapClass('invalid'));
        self::assertSame('pb-col-6', PagebuilderPrimitives::spanClass('6'));
        self::assertSame('pb-col-12', PagebuilderPrimitives::spanClass('999'));
        self::assertSame('article', PagebuilderPrimitives::tagName('article'));
        self::assertSame('section', PagebuilderPrimitives::tagName('script'));

        $app = new Application();
        $app->boot();

        $conn = $app->container()->get(ConnectionManager::class);
        self::assertInstanceOf(ConnectionManager::class, $conn);
        BaseEntity::setConnection($conn);

        $runner = $app->container()->get(MigrationRunner::class);
        self::assertInstanceOf(MigrationRunner::class, $runner);
        $runner->migrate(FileConfig::resolve(FileConfig::MIGRATIONS));

        $manager = $app->container()->get(ExtensionManager::class);
        self::assertInstanceOf(ExtensionManager::class, $manager);
        $manager->install('menu');
        $manager->attach('menu');
        $manager->install('pagebuilder');
        $manager->attach('pagebuilder');

        $registry = $app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);
        foreach (PagebuilderPrimitive::cases() as $primitive) {
            self::assertNotNull($registry->find($primitive->value));
        }

        $view = $app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $view);

        $containerHtml = $view->render('components/container.twig', [
            'props' => ['width' => ' malicious" onclick="alert(1)'],
            'children' => 'inner',
        ]);
        self::assertStringContainsString('class="pb-container pb-container-normal"', $containerHtml);
        self::assertStringNotContainsString('onclick', $containerHtml);

        $sectionHtml = $view->render('components/section.twig', [
            'props' => ['tag' => 'script'],
            'children' => 'body',
        ]);
        self::assertStringContainsString('<section class="pb-section">body</section>', $sectionHtml);

        $manager->detach('pagebuilder');
        foreach (PagebuilderPrimitive::cases() as $primitive) {
            self::assertNull($registry->find($primitive->value));
        }
        $manager->uninstall('pagebuilder');
        $manager->detach('menu');
        $manager->uninstall('menu');
    }
}
