<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\ViewName;
use Psr\Http\Message\ResponseInterface;

interface ViewRendererInterface
{
    public function render(ViewName|string $view, array $context = []): string;

    public function renderResponse(ViewName|string $view, array $context = [], int $status = 200): ResponseInterface;

    public function addPath(string $directory, bool $prepend = false): void;

    public function removePath(string $directory): void;
}
