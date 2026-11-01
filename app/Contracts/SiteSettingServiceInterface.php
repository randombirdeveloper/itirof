<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\Request\Admin\UpdateSiteSettingsRequest;
use App\DTO\Response\AdminActionResponse;

interface SiteSettingServiceInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function all(): array;

    public function updateSettings(UpdateSiteSettingsRequest $request, ?string $ip = null): AdminActionResponse;

    public function isDemoMode(): bool;

    public function isMultilingualEnabled(): bool;
}
