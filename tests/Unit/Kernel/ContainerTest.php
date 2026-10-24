<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\ContainerInterface;
use App\Contracts\FileLoaderInterface;
use App\Enums\LangKey;
use App\Exceptions\ContainerException;
use App\Exceptions\ServiceNotFoundException;
use App\Kernel\Container;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ContainerTest extends TestCase
{
    public function test_resolves_autowired_classes_and_interface_bindings(): void
    {
        $container = new Container();
        $container->singleton(FileConfig::class, static fn(): FileConfig => new FileConfig());
        $container->bind(FileLoaderInterface::class, FileLoader::class, true);

        $first = $container->get(FileLoaderInterface::class);
        $second = $container->get(FileLoaderInterface::class);

        self::assertInstanceOf(FileLoader::class, $first);
        self::assertSame($first, $second);
        self::assertSame($container, $container->get(ContainerInterface::class));
    }

    public function test_supports_transient_factories_tags_and_callable_invocation(): void
    {
        $container = new Container();
        $container->factory('transient.object', static fn(): stdClass => new stdClass());
        $container->tag('sample.tag', [FileConfig::class]);

        $one = $container->get('transient.object');
        $two = $container->get('transient.object');

        self::assertNotSame($one, $two);

        $tagged = $container->tagged('sample.tag');
        self::assertCount(1, $tagged);
        self::assertInstanceOf(FileConfig::class, $tagged[0]);

        $root = $container->call(static fn(FileConfig $cfg, string $suffix = ''): string => $cfg->root() . $suffix, ['suffix' => '/ok']);
        self::assertIsString($root);
        self::assertStringEndsWith('/ok', $root);
    }

    public function test_detects_circular_dependencies_and_missing_services(): void
    {
        $container = new Container();
        $container->bind('service.a', static fn(ContainerInterface $c): mixed => $c->get('service.b'));
        $container->bind('service.b', static fn(ContainerInterface $c): mixed => $c->get('service.a'));

        try {
            $container->get('service.a');
            self::fail('Expected circular dependency exception');
        } catch (ContainerException $exception) {
            self::assertSame(LangKey::ERROR_CONTAINER_CIRCULAR, $exception->langKey);
        }

        $this->expectException(ServiceNotFoundException::class);
        $container->get('App\\NonExistent\\MissingClass');
    }
}
