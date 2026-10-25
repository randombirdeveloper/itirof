<?php

declare(strict_types=1);

namespace Extensions\Ship\Enums;

enum ShipPageScope: string
{
    case ALL = 'all';
    case HOME = 'home';
    case SUBMIT = 'submit';
    case DETAIL = 'detail';
    case APPEAL = 'appeal';
    case KVKK = 'kvkk';

    public function label(): string
    {
        return $this->value;
    }
}
