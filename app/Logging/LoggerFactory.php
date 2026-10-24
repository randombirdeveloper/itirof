<?php

declare(strict_types=1);

namespace App\Logging;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\FileLoaderInterface;
use App\Contracts\LoggerFactoryInterface;
use App\Enums\LogChannel;
use Psr\Log\LoggerInterface;

final class LoggerFactory implements LoggerFactoryInterface
{
    private array $channels = [];

    public function __construct(
        private readonly FileConfig $fileConfig = new FileConfig(),
        private readonly FileLoaderInterface $fileLoader = new FileLoader(),
        private readonly bool $persistToFile = true,
    ) {}

    public function channel(LogChannel $channel): LoggerInterface
    {
        $existing = $this->channels[$channel->value] ?? null;
        if ($existing instanceof LoggerInterface) {
            return $existing;
        }

        $logger = new Logger($channel, $this->fileConfig, $this->fileLoader, $this->persistToFile);
        $this->channels[$channel->value] = $logger;

        return $logger;
    }
}
