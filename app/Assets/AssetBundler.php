<?php

declare(strict_types=1);

namespace App\Assets;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\FileLoaderInterface;

final readonly class AssetBundler
{
    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
    ) {}

    public function bundleCss(array $relativePaths, string $outputDistPath): array
    {
        $buffer = [];
        foreach ($relativePaths as $rel) {
            if (!is_string($rel) || $rel === '') {
                continue;
            }
            $full = $this->resolveSourceFile($rel);
            if ($full !== null && $this->fileLoader->exists($full)) {
                $buffer[] = $this->minifyCss($this->fileLoader->readFile($full));
            }
        }

        $bundled = implode("\n", $buffer);
        $this->writeDistArtifacts($outputDistPath, $bundled);

        return [
            'output' => $outputDistPath,
            'size' => strlen($bundled),
            'files_count' => count($buffer),
        ];
    }

    public function bundleJs(array $relativePaths, string $outputDistPath): array
    {
        $buffer = [];
        foreach ($relativePaths as $rel) {
            if (!is_string($rel) || $rel === '') {
                continue;
            }
            $full = $this->resolveSourceFile($rel);
            if ($full !== null && $this->fileLoader->exists($full)) {
                $buffer[] = $this->minifyJs($this->fileLoader->readFile($full));
            }
        }

        $bundled = implode("\n;\n", $buffer);
        $this->writeDistArtifacts($outputDistPath, $bundled);

        return [
            'output' => $outputDistPath,
            'size' => strlen($bundled),
            'files_count' => count($buffer),
        ];
    }

    public function minifyCss(string $css): string
    {
        $noComments = (string) preg_replace('!/\*[^*]*\*+([^/*][^*]*\*+)*/!', '', $css);
        $condensed = (string) preg_replace('/\s+/', ' ', $noComments);
        $trimmedSymbols = (string) preg_replace('/\s*([:;{}])\s*/', '$1', $condensed);

        return trim((string) preg_replace('/;}/', '}', $trimmedSymbols));
    }

    public function minifyJs(string $js): string
    {
        $noMultiLine = (string) preg_replace('!/\*[^*]*\*+([^/*][^*]*\*+)*/!', '', $js);
        $lines = explode("\n", $noMultiLine);
        $cleanLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '//')) {
                continue;
            }
            $cleanLines[] = $trimmed;
        }

        return implode("\n", $cleanLines);
    }

    private function resolveSourceFile(string $relativePath): ?string
    {
        $clean = ltrim($relativePath, '/');
        foreach ([FileConfig::PUBLIC_ASSETS_DIST, FileConfig::ASSETS_DIST] as $base) {
            $path = $this->fileConfig->path($base, $clean);
            if ($this->fileLoader->exists($path)) {
                return $path;
            }
        }

        $themeMatch = glob($this->fileConfig->path(FileConfig::THEMES) . '/*/' . FileConfig::ASSETS_DIST . '/' . $clean);
        if (is_array($themeMatch) && isset($themeMatch[0]) && $this->fileLoader->exists($themeMatch[0])) {
            return $themeMatch[0];
        }

        $extMatch = glob($this->fileConfig->path(FileConfig::EXTENSIONS) . '/*/' . FileConfig::ASSETS_DIST . '/' . $clean);
        if (is_array($extMatch) && isset($extMatch[0]) && $this->fileLoader->exists($extMatch[0])) {
            return $extMatch[0];
        }

        return null;
    }

    private function writeDistArtifacts(string $outputDistPath, string $content): void
    {
        $clean = ltrim($outputDistPath, '/');
        foreach ([FileConfig::PUBLIC_ASSETS_DIST, FileConfig::ASSETS_DIST] as $base) {
            $target = $this->fileConfig->path($base, $clean);
            $dir = dirname($target);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $this->fileLoader->writeFile($target, $content);
            if (function_exists('gzencode')) {
                $gz = gzencode($content, 9);
                if (is_string($gz)) {
                    $this->fileLoader->writeFile($target . '.gz', $gz);
                }
            }
        }
    }
}
