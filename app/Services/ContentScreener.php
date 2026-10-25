<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ContentScreenerInterface;
use App\Contracts\HookDispatcherInterface;
use App\Contracts\TranslatorInterface;
use App\DTO\ContentScreeningResult;
use App\DTO\ContentScreeningSubject;
use App\Enums\HookName;
use App\Enums\LangKey;
use App\Exceptions\ValidationException;
use App\Hooks\HookDispatcher;
use App\I18n\Translator;

final readonly class ContentScreener implements ContentScreenerInterface
{
    public function __construct(
        private HookDispatcherInterface $hooks = new HookDispatcher(),
        private TranslatorInterface $translator = new Translator(),
    ) {}

    public function screen(ContentScreeningSubject $subject): ContentScreeningResult
    {
        $filtered = $this->hooks->filter(
            HookName::CONTENT_SCREEN,
            ContentScreeningResult::allowed(),
            ['subject' => $subject],
        );

        $result = $filtered instanceof ContentScreeningResult
            ? $filtered
            : ContentScreeningResult::allowed();

        if ($result->isRejected()) {
            $field = $result->field !== null && $result->field !== '' ? $result->field : 'body';
            $key = $result->langKey !== null && $result->langKey !== ''
                ? $result->langKey
                : LangKey::ERROR_CONTENT_REJECTED->value;
            $namespace = $result->translationNamespace !== null && $result->translationNamespace !== ''
                ? $result->translationNamespace
                : 'core';
            $translated = $this->translator->get(
                $key,
                $result->params,
                $subject->locale,
                $namespace,
            );
            $messages = $translated !== $key ? [$translated, $key] : [$key];

            throw new ValidationException([$field => $messages]);
        }

        return $result;
    }
}
