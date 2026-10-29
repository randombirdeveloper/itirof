<?php

declare(strict_types=1);

namespace Extensions\Feed\Listeners;

use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\FilterListenerInterface;
use App\Contracts\SeoInterface;
use App\Enums\ConfigKey;
use App\Hooks\HookContext;
use Extensions\Feed\Enums\FeedSettingKey;
use Extensions\Feed\Repositories\FeedSettingRepository;

final readonly class FeedMetaBuildListener implements FilterListenerInterface
{
    public function __construct(
        private FeedSettingRepository $settingRepo,
        private ConfigInterface $config,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        if (!$value instanceof SeoInterface) {
            return $value;
        }

        $settings = $this->settingRepo->getMap();
        $enabled = $this->settingRepo->bool($settings, FeedSettingKey::OG_IMAGE_ENABLED->value, true);
        if (!$enabled) {
            return $value;
        }

        $serverUri = is_string($_SERVER['REQUEST_URI'] ?? null) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');

        if (preg_match('#/(?:[a-z]{2}/)?confessions?/([a-zA-Z0-9_\-]+)#', $serverUri, $matches) === 1) {
            $identifier = $matches[1];
            $imageUrl = $siteUrl . '/og-image/confession/' . $identifier;
            $value->setOpenGraph('article', imageUrl: $imageUrl);
            $value->setTwitterCard('summary_large_image', imageUrl: $imageUrl);
        }

        return $value;
    }
}
