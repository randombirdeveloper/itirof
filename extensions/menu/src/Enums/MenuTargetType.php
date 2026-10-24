<?php

declare(strict_types=1);

namespace Extensions\Menu\Enums;

enum MenuTargetType: string
{
    case ROUTE = 'route';
    case PATH = 'path';
    case EXTERNAL = 'external';
}
