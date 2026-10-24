<?php

declare(strict_types=1);

namespace Tests\Unit\Hooks;

use App\Contracts\ActionListenerInterface;
use App\Contracts\FilterListenerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\HookName;
use App\Enums\ViewName;
use App\Hooks\HookContext;
use App\Hooks\HookDispatcher;
use App\Kernel\Application;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class HookDispatcherTest extends TestCase
{
    public function testActionsRunInAscendingPriorityOrderAndIsolateFailures(): void
    {
        $dispatcher = new HookDispatcher();

        $dispatcher->addAction(
            HookName::HEADER_AFTER,
            static fn(HookContext $ctx): string => '[second:' . $ctx->getString('tag') . ']',
            priority: 50,
            extensionNamespace: 'Extensions\\Alpha',
        );

        $dispatcher->addAction(
            HookName::HEADER_AFTER,
            static function (): string {
                throw new RuntimeException('Simulated extension failure');
            },
            priority: 25,
            extensionNamespace: 'Extensions\\Broken',
        );

        $dispatcher->addAction(
            HookName::HEADER_AFTER,
            new class implements ActionListenerInterface {
                public function handle(HookContext $context): string
                {
                    return '[first]';
                }
            },
            priority: 10,
            extensionNamespace: 'Extensions\\Beta',
        );

        $output = $dispatcher->render(HookName::HEADER_AFTER, ['tag' => 'ok']);
        self::assertSame('[first][second:ok]', $output);

        $dispatcher->removeByExtension('Extensions\\Alpha');
        self::assertSame('[first]', $dispatcher->render(HookName::HEADER_AFTER, ['tag' => 'ok']));
    }

    public function testFiltersChainValuesByPriorityAndPreserveValueOnFailure(): void
    {
        $dispatcher = new HookDispatcher();

        $dispatcher->addFilter(
            HookName::PAGE_TITLE,
            static fn(mixed $value): string => (is_string($value) ? $value : '') . ' - Suffix',
            priority: 80,
            extensionNamespace: 'Extensions\\Alpha',
        );

        $dispatcher->addFilter(
            HookName::PAGE_TITLE,
            static function (): string {
                throw new RuntimeException('Filter error');
            },
            priority: 40,
            extensionNamespace: 'Extensions\\Broken',
        );

        $dispatcher->addFilter(
            HookName::PAGE_TITLE,
            new class implements FilterListenerInterface {
                public function filter(mixed $value, HookContext $context): mixed
                {
                    $prefix = $context->getString('prefix', 'Prefix');

                    return $prefix . ': ' . (is_string($value) ? $value : '');
                }
            },
            priority: 10,
            extensionNamespace: 'Extensions\\Beta',
        );

        $filtered = $dispatcher->filter(HookName::PAGE_TITLE, 'Dashboard', ['prefix' => 'Site']);
        self::assertSame('Site: Dashboard - Suffix', $filtered);

        $dispatcher->removeByExtension('Extensions\\Alpha');
        $afterDetach = $dispatcher->filter(HookName::PAGE_TITLE, 'Dashboard', ['prefix' => 'Site']);
        self::assertSame('Site: Dashboard', $afterDetach);
    }

    public function testTwigHookFunctionRendersListenerOutputWithoutModifyingTemplates(): void
    {
        $app = new Application();
        $app->boot();

        $hooks = $app->container()->get(HookDispatcherInterface::class);
        self::assertInstanceOf(HookDispatcherInterface::class, $hooks);

        $view = $app->container()->get(ViewRendererInterface::class);
        self::assertInstanceOf(ViewRendererInterface::class, $view);

        $hooks->addAction(
            HookName::HEADER_AFTER,
            static fn(): string => '<div class="ext-hook-banner">Extension Hook Active</div>',
            priority: 20,
            extensionNamespace: 'Extensions\\Example',
        );

        $html = $view->render(ViewName::HOME);
        self::assertStringContainsString('<div class="ext-hook-banner">Extension Hook Active</div>', $html);

        $hooks->removeByExtension('Extensions\\Example');
        $cleanHtml = $view->render(ViewName::HOME);
        self::assertStringNotContainsString('ext-hook-banner', $cleanHtml);
    }
}
