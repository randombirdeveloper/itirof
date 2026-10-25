<?php

declare(strict_types=1);

namespace Extensions\Poll\Services;

use App\Contracts\ErrorHandlerInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\TranslatorInterface;
use Extensions\Poll\Entities\Poll;
use Extensions\Poll\Enums\PollLang;
use Extensions\Poll\PollProvider;
use Extensions\Poll\Repositories\PollRepository;
use Throwable;

final readonly class PollOptionsSource implements PropOptionsSourceInterface
{
    public const string SOURCE_KEY = 'poll.slugs';

    public function __construct(
        private PollRepository $polls,
        private TranslatorInterface $translator,
        private ?ErrorHandlerInterface $errorHandler = null,
    ) {}

    public function key(): string
    {
        return self::SOURCE_KEY;
    }

    public function options(): array
    {
        $locale = $this->translator->locale();
        $options = [
            'latest' => $this->translator->get(PollLang::OPTION_LATEST->value, [], $locale, PollProvider::VENDOR_NAMESPACE),
        ];

        try {
            foreach ($this->polls->findAllOrdered() as $poll) {
                if ($poll instanceof Poll && $poll->slug() !== '') {
                    $options[$poll->slug()] = $this->polls->resolveQuestion($poll, $locale);
                }
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);
        }

        return $options;
    }
}
