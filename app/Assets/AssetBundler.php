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

    public function bundleModuleRegistry(array $relativePaths, string $outputDistPath): array
    {
        $buffer = ["window.__modules = window.__modules || {};"];
        $loaderCode = '';

        foreach ($relativePaths as $rel) {
            if (!is_string($rel) || $rel === '') {
                continue;
            }
            $full = $this->resolveSourceFile($rel);
            if ($full === null || !$this->fileLoader->exists($full)) {
                continue;
            }
            $content = $this->fileLoader->readFile($full);
            if ($rel === 'loader.js' || str_ends_with($rel, '/loader.js')) {
                $loaderCode = $this->minifyJs($content);
                continue;
            }
            $modName = basename($rel, '.js');
            $c = preg_replace('/export\s+default\s+function\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/', 'const defaultInit_ = $1; function $1(', $content);
            $c = preg_replace('/export\s+default\s+function\s*\(/', 'function defaultInit_(', is_string($c) ? $c : $content);
            $c = preg_replace('/export\s+default\s+class\s+([A-Za-z_$][A-Za-z0-9_$]*)/', 'const DefaultClass_ = class $1', is_string($c) ? $c : $content);
            $c = preg_replace('/export\s+default\s+class\b/', 'class DefaultClass_', is_string($c) ? $c : $content);
            $c = preg_replace('/export\s+default\s+/', 'const __expDefault = ', is_string($c) ? $c : $content);
            $c = preg_replace('/export\s+(function|const|let|var|class)\s+/', '$1 ', is_string($c) ? $c : $content);
            $c = preg_replace('/export\s*\{[^}]*\};?/', '', is_string($c) ? $c : $content);
            $min = $this->minifyJs(is_string($c) ? $c : $content);

            $buffer[] = "window.__modules['{$modName}'] = (function() {{$min};if (typeof init === 'function') return { init: init };if (typeof defaultInit_ === 'function') return { init: defaultInit_ };if (typeof DefaultClass_ !== 'undefined' && typeof DefaultClass_.init === 'function') return { init: (el) => DefaultClass_.init(el) };return {};})();";
        }

        if ($loaderCode !== '') {
            $buffer[] = $loaderCode;
        }

        $bundled = implode("\n", $buffer);
        $this->writeDistArtifacts($outputDistPath, $bundled);

        return [
            'output' => $outputDistPath,
            'size' => strlen($bundled),
            'files_count' => count($buffer),
        ];
    }

    public function minifyCss(string $css): string
    {
        $rebased = str_replace(['../webfonts/', '..//webfonts/'], 'webfonts/', $css);
        $noComments = (string) preg_replace('!/\*[^*]*\*+([^/*][^*]*\*+)*/!', '', $rebased);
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

        $joined = implode("\n", $cleanLines);
        $semi = (string) preg_replace('/;\s*\n\s*/', ';', $joined);
        $openBrace = (string) preg_replace('/\{\s*\n\s*/', '{', $semi);
        $closeBrace = (string) preg_replace('/\}\s*\n\s*/', '}', $openBrace);
        $comma = (string) preg_replace('/,\s*\n\s*/', ',', $closeBrace);

        return (string) preg_replace('/\(\s*\n\s*/', '(', $comma);
    }

    private function resolveSourceFile(string $relativePath): ?string
    {
        $clean = ltrim($relativePath, '/');
        foreach ([FileConfig::ASSETS_DIST, FileConfig::PUBLIC_ASSETS_DIST] as $base) {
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
        $target = $this->fileConfig->path(FileConfig::PUBLIC_ASSETS_DIST, $clean);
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
