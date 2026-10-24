<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\TranslatorInterface;
use Extensions\Confession\ConfessionProvider;
use Extensions\Confession\Enums\FaqGroup;

final readonly class FaqGroupOptionsSource implements PropOptionsSourceInterface
{
    public const string SOURCE_KEY = 'confession.faq_groups';

    public function __construct(
        private TranslatorInterface $translator,
    ) {}

    public function key(): string
    {
        return self::SOURCE_KEY;
    }

    public function options(): array
    {
        $locale = $this->translator->locale();
        $options = [];
        foreach (FaqGroup::cases() as $group) {
            $options[$group->value] = $this->translator->get($group->label(), [], $locale, ConfessionProvider::VENDOR_NAMESPACE);
        }

        return $options;
    }
}
