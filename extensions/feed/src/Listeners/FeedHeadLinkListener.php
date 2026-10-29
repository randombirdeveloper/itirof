<?php

declare(strict_types=1);

namespace Extensions\Feed\Listeners;

use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\FilterListenerInterface;
use App\Enums\ConfigKey;
use App\Hooks\HookContext;
use Extensions\Feed\Enums\FeedSettingKey;
use Extensions\Feed\Repositories\FeedSettingRepository;

final readonly class FeedHeadLinkListener implements FilterListenerInterface
{
    public function __construct(
        private FeedSettingRepository $settingRepo,
        private ConfigInterface $config,
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $html = is_string($value) ? $value : '';
        $settings = $this->settingRepo->getMap();

        $rssEnabled = $this->settingRepo->bool($settings, FeedSettingKey::RSS_ENABLED->value, true);
        $jsonEnabled = $this->settingRepo->bool($settings, FeedSettingKey::JSON_FEED_ENABLED->value, true);

        if (!$rssEnabled && !$jsonEnabled) {
            return $value;
        }

        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $title = htmlspecialchars($this->settingRepo->string($settings, FeedSettingKey::FEED_TITLE->value, 'RSS Feed'), ENT_QUOTES, 'UTF-8');
        $loc = $context->getString('locale', 'en');
        $locStr = $loc !== '' ? $loc : 'en';

        $tags = '';
        if ($rssEnabled) {
            $tags .= '<link rel="alternate" type="application/rss+xml" title="' . $title . '" href="' . $siteUrl . '/' . $locStr . '/feed.xml">' . "\n";
        }
        if ($jsonEnabled) {
            $tags .= '<link rel="alternate" type="application/feed+json" title="' . $title . ' (JSON)" href="' . $siteUrl . '/' . $locStr . '/feed.json">' . "\n";
        }

        return $html . $tags;
    }
}
