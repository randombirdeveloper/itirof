<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\CommandInterface;
use App\Contracts\SchedulerInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\Enums\TranslationParam;
use App\I18n\Translator;
use App\Scheduling\Scheduler;

final readonly class ScheduleRunCommand implements CommandInterface
{
    public function __construct(
        private SchedulerInterface $scheduler = new Scheduler(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return CommandName::SCHEDULE_RUN;
    }

    public function execute(array $arguments = []): string
    {
        $executed = $this->scheduler->runDue();

        return $this->translator->get(LangKey::CLI_SCHEDULE_RUN_DONE, [
            TranslationParam::COUNT->value => (string) count($executed),
        ]);
    }
}
