<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Unit;

use App\Contracts\ThemeComponentRegistryInterface;
use App\Extensions\ExtensionRegistrar;
use App\Kernel\Application;
use Extensions\Pagebuilder\Services\MissingComponentReporter;
use PHPUnit\Framework\TestCase;

final class MissingComponentReporterTest extends TestCase
{
    public function test_reports_missing_nodes_and_unique_missing_component_types(): void
    {
        $app = new Application();
        $app->boot();

        $registrar = $app->container()->get(ExtensionRegistrar::class);
        self::assertInstanceOf(ExtensionRegistrar::class, $registrar);
        $registrar->attach('menu', $registrar->loadManifest('menu'));
        $registrar->attach('pagebuilder', $registrar->loadManifest('pagebuilder'));

        $registry = $app->container()->get(ThemeComponentRegistryInterface::class);
        self::assertInstanceOf(ThemeComponentRegistryInterface::class, $registry);

        $reporter = new MissingComponentReporter($registry);

        $tree = [
            [
                'id' => 'n_000000000001',
                'type' => 'section',
                'props' => ['tag' => 'section'],
                'children' => [
                    [
                        'id' => 'n_000000000002',
                        'type' => 'heading',
                        'props' => ['text' => ['en' => 'Title', 'tr' => 'Baslik'], 'level' => 'h2'],
                        'children' => [],
                    ],
                    [
                        'id' => 'n_000000000003',
                        'type' => 'legacy_banner',
                        'props' => [],
                        'children' => [
                            [
                                'id' => 'n_000000000004',
                                'type' => 'removed_widget',
                                'props' => [],
                                'children' => [],
                            ],
                        ],
                    ],
                    [
                        'id' => 'n_000000000005',
                        'type' => 'legacy_banner',
                        'props' => [],
                        'children' => [],
                    ],
                ],
            ],
        ];

        $missingNodes = $reporter->findMissingNodes($tree);
        self::assertSame([
            ['id' => 'n_000000000003', 'type' => 'legacy_banner'],
            ['id' => 'n_000000000004', 'type' => 'removed_widget'],
            ['id' => 'n_000000000005', 'type' => 'legacy_banner'],
        ], $missingNodes);

        self::assertSame(['legacy_banner', 'removed_widget'], $reporter->missingComponentTypes($tree));

        $registrar->detach('pagebuilder', $registrar->loadManifest('pagebuilder'));
        $registrar->detach('menu', $registrar->loadManifest('menu'));
    }
}
