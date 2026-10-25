<?php

declare(strict_types=1);

namespace Extensions\Confession\Services;

use App\Contracts\ErrorHandlerInterface;
use App\Contracts\PropOptionsSourceInterface;
use App\Contracts\TranslatorInterface;
use Extensions\Confession\ConfessionProvider;
use Extensions\Confession\Entities\Category;
use Extensions\Confession\Enums\ConfessionLang;
use Extensions\Confession\Repositories\CategoryRepository;
use Throwable;

final readonly class CategoryOptionsSource implements PropOptionsSourceInterface
{
    public const string SOURCE_KEY = 'confession.categories';

    public function __construct(
        private CategoryRepository $categories,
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
            'all' => $this->translator->get(ConfessionLang::CATEGORY_ALL->value, [], $locale, ConfessionProvider::VENDOR_NAMESPACE),
        ];

        try {
            foreach ($this->categories->findActiveOrderedWithTranslations() as $category) {
                if ($category instanceof Category && $category->slug() !== '') {
                    $options[$category->slug()] = $this->categories->resolveName($category, $locale);
                }
            }
        } catch (Throwable $exception) {
            $this->errorHandler?->report($exception);
        }

        return $options;
    }
}
