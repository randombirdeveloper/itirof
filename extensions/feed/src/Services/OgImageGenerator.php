<?php

declare(strict_types=1);

namespace Extensions\Feed\Services;

use App\Config\FileConfig;
use App\Contracts\ConfigInterface;
use App\Contracts\FileLoaderInterface;
use App\Enums\ConfigKey;
use Extensions\Feed\Enums\FeedSettingKey;
use Extensions\Feed\Repositories\FeedSettingRepository;

final readonly class OgImageGenerator
{
    public function __construct(
        private ConfigInterface $config,
        private FileConfig $fileConfig,
        private FileLoaderInterface $fileLoader,
        private FeedSettingRepository $settingRepo = new FeedSettingRepository(),
    ) {}

    public function isEnabled(): bool
    {
        $settings = $this->settingRepo->getMap();

        return $this->settingRepo->bool($settings, FeedSettingKey::OG_IMAGE_ENABLED->value, true);
    }

    public function generate(string $type, string $id, string $title, ?string $subtitle = null, string $format = 'webp'): array
    {
        $cacheDir = $this->fileConfig->path(FileConfig::STORAGE_CACHE, 'og');
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        $cleanId = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $id);
        $cleanType = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $type);
        $svgPath = $cacheDir . '/' . $cleanType . '_' . $cleanId . '.svg';

        if ($this->fileLoader->exists($svgPath)) {
            $bytes = $this->fileLoader->readFile($svgPath);

            return ['bytes' => $bytes, 'mime' => 'image/svg+xml'];
        }

        $svg = $this->renderSvg($cleanType, $cleanId, $title, $subtitle);
        $this->fileLoader->writeFile($svgPath, $svg);

        return ['bytes' => $svg, 'mime' => 'image/svg+xml'];
    }

    public function renderSvg(string $type, string $id, string $title, ?string $subtitle = null): string
    {
        $siteName = $this->config->getString(ConfigKey::APP_NAME, 'itirof');
        $siteUrl = rtrim($this->config->getString(ConfigKey::SITE_URL, $this->config->getString(ConfigKey::APP_URL, FileConfig::SITE_URL)), '/');
        $displayHost = (string) parse_url($siteUrl, PHP_URL_HOST);
        if ($displayHost === '') {
            $displayHost = 'community.local';
        }

        $badgeType = strtoupper(htmlspecialchars($type, ENT_XML1, 'UTF-8'));
        $escapedSite = htmlspecialchars($siteName, ENT_XML1, 'UTF-8');
        $escapedHost = htmlspecialchars($displayHost, ENT_XML1, 'UTF-8');

        $words = explode(' ', $title);
        $lines = [];
        $current = '';
        foreach ($words as $w) {
            if (mb_strlen($current . ' ' . $w) > 36) {
                if ($current !== '') {
                    $lines[] = trim($current);
                }
                $current = $w;
                if (count($lines) >= 3) {
                    break;
                }
            } else {
                $current .= ($current === '' ? '' : ' ') . $w;
            }
        }
        if ($current !== '' && count($lines) < 3) {
            $lines[] = trim($current);
        }
        if ($lines === []) {
            $lines[] = htmlspecialchars($title, ENT_XML1, 'UTF-8');
        }

        $titleSvg = '';
        $y = 260;
        foreach ($lines as $line) {
            $titleSvg .= '<text x="80" y="' . $y . '" fill="#ffffff" font-family="system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="52" font-weight="800" letter-spacing="-0.02em">' . htmlspecialchars($line, ENT_XML1, 'UTF-8') . '</text>' . "\n";
            $y += 68;
        }

        $subtitleSvg = '';
        if ($subtitle !== null && $subtitle !== '') {
            $subWords = mb_substr($subtitle, 0, 90) . (mb_strlen($subtitle) > 90 ? '...' : '');
            $subtitleSvg = '<text x="80" y="' . ($y + 10) . '" fill="#94a3b8" font-family="system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="24" font-weight="400">' . htmlspecialchars($subWords, ENT_XML1, 'UTF-8') . '</text>';
        }

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630">
  <defs>
    <linearGradient id="ogBg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0b0f19" />
      <stop offset="50%" stop-color="#0f172a" />
      <stop offset="100%" stop-color="#1e1b4b" />
    </linearGradient>
    <linearGradient id="ogAccent" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#6366f1" />
      <stop offset="50%" stop-color="#a855f7" />
      <stop offset="100%" stop-color="#ec4899" />
    </linearGradient>
  </defs>
  <rect width="1200" height="630" fill="url(#ogBg)" />
  <rect x="0" y="0" width="1200" height="8" fill="url(#ogAccent)" />
  <circle cx="1100" cy="100" r="280" fill="#6366f1" opacity="0.12" filter="blur(60px)" />
  <circle cx="100" cy="550" r="220" fill="#ec4899" opacity="0.08" filter="blur(50px)" />
  <g transform="translate(80, 80)">
    <rect x="0" y="0" width="180" height="40" rx="20" fill="#1e1b4b" stroke="#4338ca" stroke-width="1.5" />
    <text x="90" y="26" fill="#c7d2fe" font-family="system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="14" font-weight="700" text-anchor="middle" letter-spacing="0.05em">{$badgeType}</text>
  </g>
  <g transform="translate(280, 88)">
    <text x="0" y="24" fill="#cbd5e1" font-family="system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="20" font-weight="600">{$escapedSite}</text>
  </g>
  {$titleSvg}
  {$subtitleSvg}
  <g transform="translate(80, 560)">
    <line x1="0" y1="0" x2="1040" y2="0" stroke="#1e293b" stroke-width="1" />
    <text x="0" y="32" fill="#64748b" font-family="system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="18" font-weight="500">{$escapedHost}</text>
  </g>
</svg>
SVG;
    }
}
