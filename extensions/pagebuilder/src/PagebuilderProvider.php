<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder;

use App\Contracts\ContainerInterface;
use App\Contracts\ExtensionProviderInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\ThemeComponentRegistryInterface;
use App\Extensions\ComponentDefinition;
use Extensions\Pagebuilder\Listeners\LayoutSlotListener;
use Extensions\Pagebuilder\Repositories\LayoutRepository;
use Extensions\Pagebuilder\Repositories\LayoutVersionRepository;
use Extensions\Pagebuilder\Services\LayoutRenderer;
use Extensions\Pagebuilder\Services\LayoutService;
use Extensions\Pagebuilder\Services\MissingComponentReporter;
use Extensions\Pagebuilder\Services\NodeTreeMover;
use Extensions\Pagebuilder\Services\NodeTreeValidator;
use Extensions\Pagebuilder\Services\PagebuilderPrimitives;

final class PagebuilderProvider implements ExtensionProviderInterface
{
    public const string EXTENSION_NAMESPACE = 'Extensions\\Pagebuilder';

    public function register(ContainerInterface $container): void
    {
        $container->singleton(LayoutRepository::class);
        $container->singleton(LayoutVersionRepository::class);
        $container->singleton(PagebuilderPrimitives::class);
        $container->singleton(NodeTreeValidator::class);
        $container->singleton(NodeTreeMover::class);
        $container->singleton(LayoutService::class);
        $container->singleton(LayoutRenderer::class);
        $container->singleton(LayoutSlotListener::class);
        $container->singleton(MissingComponentReporter::class);
    }

    public function boot(ContainerInterface $container, HookDispatcherInterface $hooks): void
    {
        $registry = $container->get(ThemeComponentRegistryInterface::class);
        $primitives = $container->get(PagebuilderPrimitives::class);
        if ($registry instanceof ThemeComponentRegistryInterface && $primitives instanceof PagebuilderPrimitives) {
            foreach ($primitives->definitions() as $definition) {
                if ($definition instanceof ComponentDefinition) {
                    $registry->registerExtension(self::EXTENSION_NAMESPACE, $definition);
                }
            }
        }
    }

    public function detach(ContainerInterface $container, HookDispatcherInterface $hooks): void {}
}
