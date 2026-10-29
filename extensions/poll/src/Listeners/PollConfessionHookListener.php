<?php

declare(strict_types=1);

namespace Extensions\Poll\Listeners;

use App\Contracts\TranslatorInterface;
use App\Contracts\ViewRendererInterface;
use App\Enums\Locale;
use App\Hooks\HookContext;
use Extensions\Poll\Services\PollService;

final class PollConfessionHookListener
{
    public const string COMPOSER_FIELDS_VIEW = 'components/poll-composer-fields.twig';
    public const string INLINE_CARD_VIEW = 'components/poll-inline-card.twig';

    private array $pollCache = [];

    public function __construct(
        private readonly PollService $polls,
        private readonly ViewRendererInterface $view,
        private readonly TranslatorInterface $translator,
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
        if (array_key_exists($confessionId, $this->pollCache)) {
            $poll = $this->pollCache[$confessionId];
        } else {
            $poll = $this->polls->getPollForConfession($confessionId, $locale);
            $this->pollCache[$confessionId] = $poll;
        }

        if ($poll === null) {
            return '';
        }

        return $this->view->render(self::INLINE_CARD_VIEW, [
            'poll' => $poll,
            'is_detail' => $isDetail,
        ]);
    }

    public function handleFeedLoaded(mixed $value, HookContext $context): mixed
    {
        $ids = $context->get('confession_ids', []);
        if (is_array($ids) && $ids !== []) {
            $locale = $this->resolveLocale($context);
            $batch = $this->polls->getPollsForConfessions($ids, $locale);
            foreach ($ids as $id) {
                $intId = is_numeric($id) ? (int) $id : 0;
                if ($intId > 0 && !array_key_exists($intId, $this->pollCache)) {
                    $this->pollCache[$intId] = $batch[$intId] ?? null;
                }
            }
        }

        return $value;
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
