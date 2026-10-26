<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\Request\Admin\UpdateThemeSettingsRequest;
use App\DTO\Response\AdminActionResponse;

interface ThemePreferenceServiceInterface
{
    public function setRequestCookies(array $cookies): void;

    public function defaults(): array;

    public function resolve(?array $cookies = null): array;

    public function optionsForAdmin(): array;

    public function updateDefaults(UpdateThemeSettingsRequest $request, ?string $ip = null): AdminActionResponse;
}
