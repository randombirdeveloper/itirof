<?php

declare(strict_types=1);

namespace App\DTO\Admin;

final readonly class DashboardWidget
{
    public function __construct(
        public string $key,
        public string $label,
        public int|string $value,
        public string $icon,
        public string $tone = 'primary',
        public string $permission = '',
        public ?string $url = null,
        public int $priority = 100,
        public string $extensionNamespace = '',
    ) {}

    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'value' => $this->value,
            'icon' => $this->icon,
            'tone' => $this->tone,
            'permission' => $this->permission,
            'url' => $this->url,
            'priority' => $this->priority,
            'extension_namespace' => $this->extensionNamespace,
        ];
    }
}

