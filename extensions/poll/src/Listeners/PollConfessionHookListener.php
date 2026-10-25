<?php

declare(strict_types=1);

namespace Extensions\Poll\Listeners;

use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\Locale;
use App\Hooks\HookContext;
use Extensions\Poll\Services\PollService;

final readonly class PollConfessionHookListener
{
    public const string COMPOSER_FIELDS_VIEW = 'components/poll-composer-fields.twig';
    public const string INLINE_CARD_VIEW = 'components/poll-inline-card.twig';

    public function __construct(
        private PollService $polls,
        private ViewRendererInterface $view,
        private TranslatorInterface $translator,
    ) {}

    public function renderComposerFields(HookContext $context): string
    {
        $locale = $this->resolveLocale($context);

        return $this->view->render(self::COMPOSER_FIELDS_VIEW, [
            'locale' => $locale->value,
        ]);
    }

    public function renderConfessionPoll(HookContext $context, bool $isDetail = false): string
    {
        $rawId = $context->get('confession_id', 0);
        $confessionId = is_int($rawId) ? $rawId : (is_numeric($rawId) ? (int) $rawId : 0);
        if ($confessionId <= 0) {
            return '';
        }

        $locale = $this->resolveLocale($context);
        $poll = $this->polls->getPollForConfession($confessionId, $locale);
        if ($poll === null) {
            return '';
        }

        return $this->view->render(self::INLINE_CARD_VIEW, [
            'poll' => $poll,
            'is_detail' => $isDetail,
        ]);
    }

    public function handleConfessionCreated(mixed $value, HookContext $context): mixed
    {
        $rawId = $context->get('confession_id', $value);
        $confessionId = is_int($rawId) ? $rawId : (is_numeric($rawId) ? (int) $rawId : 0);
        $question = $context->get('poll_question', '');
        $options = $context->get('poll_options', []);
        $serialCode = $context->get('serial_code', '');
        $status = $context->get('status', 'published');
        $isPublished = !is_string($status) || in_array($status, ['published', 'featured'], true);

        if ($confessionId > 0 && is_string($question) && trim($question) !== '' && is_array($options)) {
            $this->polls->createFromConfession(
                $confessionId,
                is_string($serialCode) ? $serialCode : '',
                $question,
                $options,
                $this->resolveLocale($context),
                $isPublished,
            );
        }

        return $value;
    }

    private function resolveLocale(HookContext $context): Locale
    {
        $raw = $context->get('locale', '');
        if (is_string($raw) && $raw !== '') {
            return Locale::tryFrom($raw) ?? $this->translator->locale();
        }

        return $this->translator->locale();
    }
}
