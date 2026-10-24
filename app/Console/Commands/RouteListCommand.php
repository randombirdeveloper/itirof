<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\CommandInterface;
use App\Contracts\RouterInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\Http\Routing\RouteDefinition;
use App\Http\Routing\Router;
use App\I18n\Translator;

final readonly class RouteListCommand implements CommandInterface
{
    public function __construct(
        private RouterInterface $router = new Router(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return CommandName::ROUTE_LIST;
    }

    public function execute(array $arguments = []): string
    {
        $lines = [$this->translator->get(LangKey::CLI_ROUTE_LIST)];
        foreach ($this->router->routes() as $route) {
            if ($route instanceof RouteDefinition) {
                $lines[] = sprintf(
                    '%s %s -> %s::%s',
                    $route->method->value,
                    $route->routeName,
                    $route->controller,
                    $route->action,
                );
            }
        }

        return implode("\n", $lines);
    }
}
