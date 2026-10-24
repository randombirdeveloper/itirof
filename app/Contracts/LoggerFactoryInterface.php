<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\LogChannel;
use Psr\Log\LoggerInterface;

interface LoggerFactoryInterface
{
    public function channel(LogChannel $channel): LoggerInterface;
}
