<?php

declare(strict_types=1);

namespace Extensions\Media\Services;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\FileLoaderInterface;

final readonly class MediaImageProcessor
{
    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
    ) {}

    public function inspectAndSanitize(string $relativePath, string $mime, bool $stripExif): array
    {
        $fullPath = $this->fileConfig->path(FileConfig::UPLOAD_DIR, $relativePath);
        if (!is_file($fullPath)) {
            return ['width' => null, 'height' => null, 'sha256' => '', 'size' => 0];
        }

        $bytes = $this->fileLoader->readFile($fullPath);
        if ($stripExif && $mime === 'image/jpeg') {
            $bytes = $this->stripJpegExif($bytes);
            $this->fileLoader->writeFile($fullPath, $bytes);
        }

        $width = null;
        $height = null;
        if (str_starts_with($mime, 'image/') && function_exists('getimagesizefromstring')) {
            $dims = getimagesizefromstring($bytes);
            if (is_array($dims)) {
                $width = (int) $dims[0];
                $height = (int) $dims[1];
            }
        }

        return [
            'width' => $width,
            'height' => $height,
            'sha256' => hash('sha256', $bytes),
            'size' => strlen($bytes),
        ];
    }

    public function generateResponsiveVariants(string $relativePath, string $mime): array
    {
        $fullPath = $this->fileConfig->path(FileConfig::UPLOAD_DIR, $relativePath);
        if (!is_file($fullPath) || !str_starts_with($mime, 'image/')) {
            return [];
        }

        $bytes = $this->fileLoader->readFile($fullPath);
        if ($bytes === '') {
            return [];
        }

        $origW = 1280;
        $origH = 720;
        if (function_exists('getimagesizefromstring')) {
            $dims = getimagesizefromstring($bytes);
            if (is_array($dims)) {
                $origW = max(1, (int) $dims[0]);
                $origH = max(1, (int) $dims[1]);
            }
        }

        $breakpoints = [
            'thumb' => 320,
            'medium' => 640,
            'large' => 960,
            'xlarge' => 1280,
        ];

        $relDir = dirname($relativePath);
        $baseName = pathinfo($relativePath, PATHINFO_FILENAME);
        $results = [];

        foreach ($breakpoints as $key => $maxW) {
            $scale = min($maxW / $origW, 1.0);
            $targetW = max(1, (int) round($origW * $scale));
            $targetH = max(1, (int) round($origH * $scale));

            $variantFilename = ($relDir === '.' || $relDir === '' ? '' : $relDir . '/') . $baseName . '_' . $key . '.webp';
            $targetFullPath = $this->fileConfig->path(FileConfig::UPLOAD_DIR, $variantFilename);

            if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
                $src = imagecreatefromstring($bytes);
                if ($src !== false) {
                    $target = imagecreatetruecolor($targetW, $targetH);
                    imagealphablending($target, false);
                    imagesavealpha($target, true);
                    imagecopyresampled($target, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
                    imagewebp($target, $targetFullPath, 85);
                    imagedestroy($target);
                    imagedestroy($src);
                }
            } else {
                $this->fileLoader->writeFile($targetFullPath, $bytes);
            }

            $size = is_file($targetFullPath) ? (int) filesize($targetFullPath) : strlen($bytes);

            $results[] = [
                'key' => $key,
                'filename' => basename($variantFilename),
                'relative_path' => $variantFilename,
                'mime' => 'image/webp',
                'width' => $targetW,
                'height' => $targetH,
                'size' => $size,
            ];
        }

        return $results;
    }

    public function stripJpegExif(string $bytes): string
    {
        if (!str_starts_with($bytes, "\xFF\xD8")) {
            return $bytes;
        }

        $out = "\xFF\xD8";
        $len = strlen($bytes);
        $offset = 2;

        while ($offset + 4 <= $len && $bytes[$offset] === "\xFF") {
            $marker = ord($bytes[$offset + 1]);
            if ($marker === 0xDA || $marker === 0xD9) {
                $out .= substr($bytes, $offset);
                break;
            }
            $segLen = (ord($bytes[$offset + 2]) << 8) | ord($bytes[$offset + 3]);
            if ($segLen < 2 || $offset + 2 + $segLen > $len) {
                $out .= substr($bytes, $offset);
                break;
            }
            if ($marker < 0xE1 || $marker > 0xEF) {
                $out .= substr($bytes, $offset, 2 + $segLen);
            }
            $offset += 2 + $segLen;
        }

        return $out;
    }
}
