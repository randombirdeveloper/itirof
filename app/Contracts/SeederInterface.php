<?php

declare(strict_types=1);

namespace App\Contracts;

interface SeederInterface
{
    public function run(): void;
}
