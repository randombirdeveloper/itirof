<?php

declare(strict_types=1);

namespace App\Contracts;

interface ResponseDtoInterface
{
    public function toArray(): array;
}
