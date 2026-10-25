<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\AdminSidebarState;

interface AdminSidebarRendererInterface
{
    public function buildContext(
        string $activePageName = '',
        string $sidebarState = AdminSidebarState::EXPANDED->value,
        ?int $userId = null,
    ): array;

    public function render(
        string $activePageName = '',
        string $sidebarState = AdminSidebarState::EXPANDED->value,
        ?int $userId = null,
    ): string;
}
