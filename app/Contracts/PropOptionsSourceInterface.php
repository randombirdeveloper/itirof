<?php

declare(strict_types=1);

namespace App\Contracts;

interface PropOptionsSourceInterface
{
    public function key(): string;

    public function options(): array;
}
