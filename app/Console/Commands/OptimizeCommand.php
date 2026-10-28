<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Cache\CacheOptimizer;
use App\Contracts\CacheWarmerInterface;
use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\Enums\TranslationParam;
use App\I18n\Translator;

final readonly class OptimizeCommand implements CommandInterface
{
    public function __construct(
        private CommandName $commandName = CommandName::OPTIMIZE,
        private CacheWarmerInterface $optimizer = new CacheOptimizer(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return $this->commandName;
    }

    public function execute(array $arguments = []): string
    {
        if ($this->commandName === CommandName::OPTIMIZE_CLEAR) {
            $this->optimizer->clear();

            return $this->translator->get(LangKey::CLI_OPTIMIZE_CLEARED);
        }

        $artifacts = $this->optimizer->warmup();

        return $this->translator->get(LangKey::CLI_OPTIMIZE_DONE, [
            TranslationParam::COUNT->value => (string) count($artifacts),
        ]);
    }
}

