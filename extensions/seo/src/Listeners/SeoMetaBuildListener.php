<?php

declare(strict_types=1);

namespace Extensions\Seo\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Contracts\SeoInterface;
use App\Hooks\HookContext;
use Extensions\Seo\Entities\SeoMetaRule;
use Extensions\Seo\Repositories\SeoMetaRuleRepository;

final readonly class SeoMetaBuildListener implements FilterListenerInterface
{
    public function __construct(
        private SeoMetaRuleRepository $metaRuleRepo = new SeoMetaRuleRepository(),
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        if (!$value instanceof SeoInterface) {
            return $value;
        }

        $serverUri = is_string($_SERVER['REQUEST_URI'] ?? null) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
        $rule = $this->metaRuleRepo->findByPath($serverUri);

        if ($rule instanceof SeoMetaRule) {
            if ($rule->title() !== null && $rule->title() !== '') {
                $value->setTitle($rule->title());
            }
            if ($rule->description() !== null && $rule->description() !== '') {
                $value->setDescription($rule->description());
            }
            if ($rule->keywords() !== null && $rule->keywords() !== '') {
                $value->setKeywords($rule->keywords());
            }
            if ($rule->robots() !== null && $rule->robots() !== '') {
                $value->setRobots($rule->robots());
            }
            if ($rule->ogImage() !== null && $rule->ogImage() !== '') {
                $value->setOpenGraph('website', imageUrl: $rule->ogImage());
            }
        }

        return $value;
    }
}
