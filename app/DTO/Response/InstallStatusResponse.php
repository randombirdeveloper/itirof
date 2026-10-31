<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class InstallStatusResponse implements ResponseDtoInterface
{
    public function __construct(
        public bool $installed,
        public int $tables_created,
        public array $attached_extensions,
        public int $seeded_count,
        public string $admin_email,
        public string $active_theme,
        public string $admin_theme,
    ) {}

    public function toArray(): array
    {
        return [
            'installed' => $this->installed,
            'tables_created' => $this->tables_created,
            'attached_extensions' => $this->attached_extensions,
            'seeded_count' => $this->seeded_count,
            'admin_email' => $this->admin_email,
            'active_theme' => $this->active_theme,
            'admin_theme' => $this->admin_theme,
        ];
    }
}
