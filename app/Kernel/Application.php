<?php

declare(strict_types=1);

namespace App\Kernel;

use App\Config\ConfigRepository;
use App\Contracts\ContainerInterface;
use App\Contracts\ErrorHandlerInterface;
use App\Contracts\HttpKernelInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\Response\ErrorResponse;
use App\Exceptions\ContainerException;
use App\Exceptions\ValidationException;
use App\Extensions\ExtensionRuntime;
use App\Http\JsonResponder;
use App\Logging\LoggerFactory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class Application
{
    private bool $booted = false;

    public function __construct(
        private readonly ContainerInterface $container = new Container(),
        private readonly ProviderRegistry $providers = new ProviderRegistry(),
    ) {
        $this->container->instance(self::class, $this);
        $this->container->instance(ProviderRegistry::class, $this->providers);
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->providers->registerAll($this->container);
        $this->providers->bootAll($this->container);

        if ($this->container->has(ExtensionRuntime::class)) {
            $runtime = $this->container->get(ExtensionRuntime::class);
            if ($runtime instanceof ExtensionRuntime) {
                $runtime->bootAttached();
            }
        }

        $this->booted = true;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    public function container(): ContainerInterface
    {
        return $this->container;
    }

    public function providers(): ProviderRegistry
    {
        return $this->providers;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            if (!$this->booted) {
                $this->boot();
            }

            $kernel = $this->container->get(HttpKernelInterface::class);
            if (!$kernel instanceof HttpKernelInterface) {
                throw new ContainerException();
            }

            return $kernel->handle($request);
        } catch (Throwable $exception) {
            $handler = $this->resolveErrorHandler();
            $requestId = $request->getAttribute('request_id');
            $handler->report($exception, is_string($requestId) ? $requestId : '');

            $status = $handler->resolveStatus($exception);
            $langKey = $handler->resolveLangKey($exception);
            $message = $this->container->has(TranslatorInterface::class)
                && ($translator = $this->container->get(TranslatorInterface::class)) instanceof TranslatorInterface
                ? $translator->get($langKey)
                : $langKey->value;
            $errors = $exception instanceof ValidationException ? $exception->errors : [];

            return (new JsonResponder())->respond(
                new ErrorResponse($status->value, $langKey->value, $message, $errors),
                $status,
            );
        }
    }

    private function resolveErrorHandler(): ErrorHandlerInterface
    {
        if ($this->container->has(ErrorHandlerInterface::class)) {
            $resolved = $this->container->get(ErrorHandlerInterface::class);
            if ($resolved instanceof ErrorHandlerInterface) {
                return $resolved;
            }
        }

        return new ErrorHandler(new LoggerFactory(persistToFile: false), new ConfigRepository());
    }
}
