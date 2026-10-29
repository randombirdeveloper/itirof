<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Contracts\ActionListenerInterface;
use App\Contracts\ContainerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\FilterListenerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Enums\LogChannel;
use App\Kernel\Container;
use App\Logging\LoggerFactory;
use Throwable;

final class HookDispatcher implements HookDispatcherInterface
{
    private array $actions = [];
    private array $filters = [];
    private int $sequence = 0;

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly LoggerFactory $loggerFactory = new LoggerFactory(),
        private readonly ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function addAction(
        HookName|string $hook,
        callable|ActionListenerInterface|string $listener,
        int $priority = 50,
        ?string $extensionNamespace = null,
    ): void {
        $key = $hook instanceof HookName ? $hook->value : $hook;
        $list = is_array($this->actions[$key] ?? null) ? $this->actions[$key] : [];
        $list[] = [
            'priority' => $priority,
            'sequence' => ++$this->sequence,
            'listener' => $listener,
            'extension' => $extensionNamespace,
        ];
        $this->actions[$key] = $list;
    }

    public function addFilter(
        HookName|string $hook,
        callable|FilterListenerInterface|string $listener,
        int $priority = 50,
        ?string $extensionNamespace = null,
    ): void {
        $key = $hook instanceof HookName ? $hook->value : $hook;
        $list = is_array($this->filters[$key] ?? null) ? $this->filters[$key] : [];
        $list[] = [
            'priority' => $priority,
            'sequence' => ++$this->sequence,
            'listener' => $listener,
            'extension' => $extensionNamespace,
        ];
        $this->filters[$key] = $list;
    }

    public function dispatch(HookName|string $hook, array $context = []): array
    {
        $key = $hook instanceof HookName ? $hook->value : $hook;
        $entries = $this->sortedEntries($this->actions[$key] ?? []);
        $hookContext = HookContext::from($key, $context);
        $outputs = [];

        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $listener = $entry['listener'] ?? null;
            try {
                $result = $this->invokeAction($listener, $hookContext);
                if (is_string($result) && $result !== '') {
                    $outputs[] = $result;
                }
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception);
                $this->loggerFactory->channel(LogChannel::EXTENSION)->error(LangKey::LOG_HOOK_ACTION_FAILED->value, [
                    'hook' => $key,
                    'extension' => $entry['extension'] ?? 'core',
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $outputs;
    }

    public function filter(HookName|string $hook, mixed $value, array $context = []): mixed
    {
        $key = $hook instanceof HookName ? $hook->value : $hook;
        $entries = $this->sortedEntries($this->filters[$key] ?? []);
        $hookContext = HookContext::from($key, $context);
        $current = $value;

        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $listener = $entry['listener'] ?? null;
            try {
                $current = $this->invokeFilter($listener, $current, $hookContext);
            } catch (Throwable $exception) {
                $this->errorHandler?->report($exception);
                $this->loggerFactory->channel(LogChannel::EXTENSION)->error(LangKey::LOG_HOOK_FILTER_FAILED->value, [
                    'hook' => $key,
                    'extension' => $entry['extension'] ?? 'core',
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $current;
    }

    public function render(HookName|string $hook, array $context = []): string
    {
        $actionOutput = implode('', array_filter($this->dispatch($hook, $context), 'is_string'));
        $filtered = $this->filter($hook, $actionOutput, $context);

        return is_string($filtered) ? $filtered : $actionOutput;
    }

    public function removeByExtension(string $extensionNamespace): void
    {
        foreach ($this->actions as $hook => $list) {
            if (!is_array($list)) {
                continue;
            }
            $this->actions[$hook] = array_values(array_filter(
                $list,
                static fn(mixed $item): bool => is_array($item) && ($item['extension'] ?? null) !== $extensionNamespace,
            ));
        }

        foreach ($this->filters as $hook => $list) {
            if (!is_array($list)) {
                continue;
            }
            $this->filters[$hook] = array_values(array_filter(
                $list,
                static fn(mixed $item): bool => is_array($item) && ($item['extension'] ?? null) !== $extensionNamespace,
            ));
        }
    }

    private function sortedEntries(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $entries = $raw;
        usort(
            $entries,
            static function (mixed $a, mixed $b): int {
                $pa = is_array($a) && is_int($a['priority'] ?? null) ? $a['priority'] : 50;
                $pb = is_array($b) && is_int($b['priority'] ?? null) ? $b['priority'] : 50;
                if ($pa !== $pb) {
                    return $pa <=> $pb;
                }
                $sa = is_array($a) && is_int($a['sequence'] ?? null) ? $a['sequence'] : 0;
                $sb = is_array($b) && is_int($b['sequence'] ?? null) ? $b['sequence'] : 0;

                return $sa <=> $sb;
            },
        );

        return $entries;
    }

    private function invokeAction(mixed $listener, HookContext $context): mixed
    {
        if (is_string($listener) && class_exists($listener)) {
            $listener = $this->container->get($listener);
        }

        if ($listener instanceof ActionListenerInterface) {
            return $listener->handle($context);
        }

        if (is_callable($listener)) {
            return $listener($context);
        }

        return null;
    }

    private function invokeFilter(mixed $listener, mixed $value, HookContext $context): mixed
    {
        if (is_string($listener) && class_exists($listener)) {
            $listener = $this->container->get($listener);
        }

        if ($listener instanceof FilterListenerInterface) {
            return $listener->filter($value, $context);
        }

        if (is_callable($listener)) {
            return $listener($value, $context);
        }

        return $value;
    }
}
