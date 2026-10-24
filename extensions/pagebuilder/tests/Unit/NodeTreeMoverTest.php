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
use Extensions\Pagebuilder\Services\NodeTreeMover;
use PHPUnit\Framework\TestCase;

final class NodeTreeMoverTest extends TestCase
{
    private NodeTreeMover $mover;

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

        $mover = $app->container()->get(NodeTreeMover::class);
        self::assertInstanceOf(NodeTreeMover::class, $mover);
        $this->mover = $mover;
    }

    public function test_insert_update_move_duplicate_delete_and_cycle_accepts_enforcement(): void
    {
        $tree = [];
        $tree = $this->mover->insertNode($tree, 'section', ['tag' => 'section'], null, null, 'n_000000000001');
        $tree = $this->mover->insertNode($tree, 'container', ['width' => 'wide'], 'n_000000000001', null, 'n_000000000002');
        $tree = $this->mover->insertNode($tree, 'row', ['gap' => 'md'], 'n_000000000002', null, 'n_000000000003');
        $tree = $this->mover->insertNode($tree, 'column', ['span' => '6'], 'n_000000000003', null, 'n_000000000004');
        $tree = $this->mover->insertNode($tree, 'column', ['span' => '6'], 'n_000000000003', 0, 'n_000000000005');

        self::assertSame(['n_000000000005', 'n_000000000004'], $this->childIds($tree, 'n_000000000003'));

        $tree = $this->mover->updateNodeProps($tree, 'n_000000000005', ['span' => '12']);
        $col5 = $this->mover->findNodeById($tree, 'n_000000000005');
        self::assertNotNull($col5);
        $col5Props = is_array($col5['props'] ?? null) ? $col5['props'] : [];
        self::assertSame('12', $col5Props['span'] ?? null);

        try {
            $this->mover->moveNode($tree, 'n_000000000001', 'n_000000000004', 0);
            self::fail('Expected cycle rejection when moving parent into descendant');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $this->mover->insertNode($tree, 'heading', ['text' => ['en' => 'Title']], 'n_000000000003');
            self::fail('Expected accepts rejection when inserting heading directly into row');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $tree = $this->mover->moveNode($tree, 'n_000000000005', 'n_000000000003', 1);
        self::assertSame(['n_000000000004', 'n_000000000005'], $this->childIds($tree, 'n_000000000003'));

        $tree = $this->mover->duplicateSubtree($tree, 'n_000000000005');
        $afterDupIds = $this->childIds($tree, 'n_000000000003');
        self::assertCount(3, $afterDupIds);
        self::assertNotSame('n_000000000005', $afterDupIds[2]);

        $tree = $this->mover->deleteNode($tree, 'n_000000000004');
        self::assertCount(2, $this->childIds($tree, 'n_000000000003'));
    }

    private function childIds(array $tree, string $parentId): array
    {
        $node = $this->mover->findNodeById($tree, $parentId);
        $children = is_array($node) && is_array($node['children'] ?? null) ? $node['children'] : [];
        $ids = [];
        foreach ($children as $child) {
            if (is_array($child) && is_string($child['id'] ?? null)) {
                $ids[] = $child['id'];
            }
        }

        return $ids;
    }
}
