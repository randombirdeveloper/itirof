<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Cache\RedisCache;
use App\Contracts\CacheStoreInterface;
use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\I18n\Translator;

final readonly class CacheClearCommand implements CommandInterface
{
    public function __construct(
        private CacheStoreInterface $cache = new RedisCache(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return CommandName::CACHE_CLEAR;
    }

    public function execute(array $arguments = []): string
    {
        $this->cache->clear();

        return $this->translator->get(LangKey::CLI_CACHE_CLEARED);
    }
}
