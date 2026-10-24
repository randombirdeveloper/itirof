<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\CommandName;

interface CommandInterface
{
    public function name(): CommandName;

    public function execute(array $arguments = []): string;
}
