<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\CommandInterface;
use App\Contracts\TranslatorInterface;
use App\Enums\CommandName;
use App\Enums\LangKey;
use App\Enums\TranslationParam;
use App\Exceptions\ExtensionException;
use App\Extensions\ExtensionManager;
use App\I18n\Translator;

final readonly class ExtensionLifecycleCommand implements CommandInterface
{
    public function __construct(
        private CommandName $commandName = CommandName::EXTENSION_INSTALL,
        private ExtensionManager $extensions = new ExtensionManager(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function name(): CommandName
    {
        return $this->commandName;
    }

    public function execute(array $arguments = []): string
    {
        $slug = is_string($arguments[0] ?? null) ? trim($arguments[0]) : '';
        if ($slug === '') {
            throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID);
        }

        match ($this->commandName) {
            CommandName::EXTENSION_INSTALL => $this->extensions->install($slug),
            CommandName::EXTENSION_ATTACH => $this->extensions->attach($slug),
            CommandName::EXTENSION_DETACH => $this->extensions->detach($slug),
            CommandName::EXTENSION_UNINSTALL => $this->extensions->uninstall($slug),
            default => throw new ExtensionException(LangKey::ERROR_EXTENSION_INVALID),
        };

        return $this->translator->get(LangKey::CLI_EXTENSION_DONE, [
            TranslationParam::NAME->value => $slug,
        ]);
    }
}
