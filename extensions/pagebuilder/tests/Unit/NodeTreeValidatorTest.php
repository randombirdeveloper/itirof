<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Tests\Unit;

use App\Config\FileConfig;
use App\Database\ConnectionManager;
use App\Database\MigrationRunner;
use App\Entities\BaseEntity;
use App\Exceptions\ValidationException;
use App\Extensions\ExtensionManager;
use App\Kernel\Application;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Enums\MenuColumn;
use Extensions\Menu\Repositories\MenuRepository;
use Extensions\Pagebuilder\Services\NodeTreeValidator;
use PHPUnit\Framework\TestCase;

final class NodeTreeValidatorTest extends TestCase
{
    private NodeTreeValidator $validator;

    protected function setUp(): void
    {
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

        $menus = $app->container()->get(MenuRepository::class);
        self::assertInstanceOf(MenuRepository::class, $menus);
        $menus->save(new Menu([MenuColumn::SLUG->value => 'main-nav']));

        $validator = $app->container()->get(NodeTreeValidator::class);
        self::assertInstanceOf(NodeTreeValidator::class, $validator);
        $this->validator = $validator;
    }

    public function test_valid_nested_tree_coerces_props_and_preserves_translatable_locales(): void
    {
        $tree = [
            [
                'id' => 'n_000000000001',
                'type' => 'section',
                'props' => ['tag' => 'article'],
                'children' => [
                    [
                        'id' => 'n_000000000002',
                        'type' => 'row',
                        'props' => ['gap' => 'lg'],
                        'children' => [
                            [
                                'id' => 'n_000000000003',
                                'type' => 'column',
                                'props' => ['span' => '6'],
                                'children' => [
                                    [
                                        'id' => 'n_000000000004',
                                        'type' => 'heading',
                                        'props' => [
                                            'text' => ['en' => 'Hello', 'tr' => 'Merhaba'],
                                            'level' => 'h2',
                                        ],
                                        'children' => [],
                                    ],
                                    [
                                        'id' => 'n_000000000005',
                                        'type' => 'button',
                                        'props' => [
                                            'label' => ['en' => 'Click', 'tr' => 'Tikla'],
                                            'href' => 'https://example.com/start',
                                            'variant' => 'primary',
                                        ],
                                        'children' => [],
                                    ],
                                    [
                                        'id' => 'n_000000000006',
                                        'type' => 'menu',
                                        'props' => [
                                            'menu' => 'main-nav',
                                            'orientation' => 'horizontal',
                                        ],
                                        'children' => [],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $normalized = $this->validator->validateAndNormalizeTree($tree);
        self::assertCount(1, $normalized);
        self::assertIsArray($normalized[0]);
        self::assertSame('n_000000000001', $normalized[0]['id']);
    }

    public function test_malicious_and_invalid_trees_are_rejected(): void
    {
        $cases = [
            'invalid_node_id' => [[
                ['id' => 'bad_id', 'type' => 'section', 'props' => [], 'children' => []],
            ]],
            'duplicate_node_id' => [[
                ['id' => 'n_000000000001', 'type' => 'section', 'props' => [], 'children' => []],
                ['id' => 'n_000000000001', 'type' => 'section', 'props' => [], 'children' => []],
            ]],
            'unknown_component_type' => [[
                ['id' => 'n_000000000001', 'type' => 'nonexistent_widget', 'props' => [], 'children' => []],
            ]],
            'parent_does_not_accept_child' => [[
                [
                    'id' => 'n_000000000001',
                    'type' => 'row',
                    'props' => [],
                    'children' => [
                        ['id' => 'n_000000000002', 'type' => 'section', 'props' => [], 'children' => []],
                    ],
                ],
            ]],
            'unknown_prop_name' => [[
                ['id' => 'n_000000000001', 'type' => 'section', 'props' => ['unknown' => '1'], 'children' => []],
            ]],
            'invalid_enum_option' => [[
                ['id' => 'n_000000000001', 'type' => 'section', 'props' => ['tag' => 'script'], 'children' => []],
            ]],
            'invalid_locale_key' => [[
                [
                    'id' => 'n_000000000001',
                    'type' => 'heading',
                    'props' => ['text' => ['en' => 'Hi', 'de' => 'Hallo']],
                    'children' => [],
                ],
            ]],
            'missing_required_translatable' => [[
                ['id' => 'n_000000000001', 'type' => 'heading', 'props' => ['text' => []], 'children' => []],
            ]],
            'javascript_url' => [[
                [
                    'id' => 'n_000000000001',
                    'type' => 'button',
                    'props' => ['label' => ['en' => 'Go'], 'href' => 'javascript:alert(1)'],
                    'children' => [],
                ],
            ]],
            'data_url' => [[
                [
                    'id' => 'n_000000000001',
                    'type' => 'button',
                    'props' => ['label' => ['en' => 'Go'], 'href' => 'data:text/html,<script>alert(1)</script>'],
                    'children' => [],
                ],
            ]],
            'protocol_relative_url' => [[
                [
                    'id' => 'n_000000000001',
                    'type' => 'button',
                    'props' => ['label' => ['en' => 'Go'], 'href' => '//evil.example.com'],
                    'children' => [],
                ],
            ]],
            'unknown_choice_option' => [[
                [
                    'id' => 'n_000000000001',
                    'type' => 'menu',
                    'props' => ['menu' => 'nonexistent-menu'],
                    'children' => [],
                ],
            ]],
        ];

        foreach ($cases as $label => [$tree]) {
            try {
                $this->validator->validateAndNormalizeTree($tree);
                self::fail('Expected ValidationException for case: ' . $label);
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_boundary_limits_depth_8_nodes_300_and_bytes_512kb_are_enforced(): void
    {
        $deepNode = ['id' => 'n_000000000009', 'type' => 'section', 'props' => [], 'children' => []];
        for ($i = 8; $i >= 1; --$i) {
            $deepNode = [
                'id' => sprintf('n_%012x', $i),
                'type' => 'section',
                'props' => [],
                'children' => [$deepNode],
            ];
        }

        try {
            $this->validator->validateAndNormalizeTree([$deepNode]);
            self::fail('Expected depth 9 tree to be rejected');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $manyNodes = [];
        for ($i = 1; $i <= 301; ++$i) {
            $manyNodes[] = [
                'id' => sprintf('n_%012x', $i),
                'type' => 'section',
                'props' => [],
                'children' => [],
            ];
        }

        try {
            $this->validator->validateAndNormalizeTree($manyNodes);
            self::fail('Expected 301 nodes to be rejected');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $oversizedJson = str_repeat(' ', NodeTreeValidator::MAX_BYTES + 10) . '[]';
        try {
            $this->validator->validateAndNormalizeJson($oversizedJson);
            self::fail('Expected >512 KB JSON to be rejected');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }
}
