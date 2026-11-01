<?php

declare(strict_types=1);

namespace Extensions\Menu\Services;

use App\Contracts\PropOptionsSourceInterface;
use Extensions\Menu\Entities\Menu;
use Extensions\Menu\Repositories\MenuRepository;

final readonly class MenuOptionsSource implements PropOptionsSourceInterface
{
    public const string SOURCE_KEY = 'menu.slugs';

    public function __construct(
        private MenuRepository $menus,
    ) {}

    public function key(): string
    {
        return self::SOURCE_KEY;
    }

    public function options(): array
    {
        $options = [];
        foreach ($this->menus->findAllOrdered() as $menu) {
            if ($menu instanceof Menu && $menu->slug() !== '') {
                $options[$menu->slug()] = $menu->slug();
            }
        }

        return $options !== [] ? $options : ['header-main' => 'header-main'];
    }
}
