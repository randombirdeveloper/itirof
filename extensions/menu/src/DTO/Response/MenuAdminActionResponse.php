<?php

declare(strict_types=1);

namespace Extensions\Menu\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class MenuAdminActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $action,
        public int $menuId,
        public string $slug = '',
        public ?int $itemId = null,
    ) {}

    public function toArray(): array
    {
        return [
            'action' => $this->action,
            'menu_id' => $this->menuId,
            'slug' => $this->slug,
            'item_id' => $this->itemId,
        ];
    }
}
