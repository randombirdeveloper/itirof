<?php

declare(strict_types=1);

namespace App\Support;

use App\Config\FileConfig;
use App\Config\FileLoader;
use App\Contracts\FileLoaderInterface;
use App\Contracts\SiteContextInterface;
use App\Contracts\UploaderInterface;
use App\Enums\AllowedFileType;
use App\Enums\HttpStatus;
use App\Enums\LangKey;
use App\Exceptions\UploadException;
use finfo;
use Psr\Http\Message\UploadedFileInterface;

final readonly class Uploader implements UploaderInterface
{
    private const int DEFAULT_MAX_BYTES = 5_242_880;

    public function __construct(
        private FileConfig $fileConfig = new FileConfig(),
        private FileLoaderInterface $fileLoader = new FileLoader(),
        private ?SiteContextInterface $siteContext = null,
    ) {}

    public function store(UploadedFileInterface $file, ?int $maxBytes = null): array
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }

        $limit = $maxBytes ?? self::DEFAULT_MAX_BYTES;
        $size = $file->getSize();
        if ($size === null || $size <= 0 || $size > $limit) {
            throw new UploadException(LangKey::ERROR_UPLOAD_TOO_LARGE, HttpStatus::UNPROCESSABLE_ENTITY);
        }

        $clientName = (string) ($file->getClientFilename() ?? '');
        $this->assertSafeClientFilename($clientName);

        $ext = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        if ($ext === '') {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }

        $stream = $file->getStream();
        $stream->rewind();
        $contents = $stream->read($limit + 1);
        if (strlen($contents) > $limit) {
            throw new UploadException(LangKey::ERROR_UPLOAD_TOO_LARGE, HttpStatus::UNPROCESSABLE_ENTITY);
        }

        $detectedMime = $this->detectMime($contents);
        $allowedType = AllowedFileType::tryFrom($detectedMime);
        if ($allowedType === null || !in_array($ext, $allowedType->allowedExtensions(), true)) {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }
        if (preg_match('/<\?(?:php|=)/i', $contents) === 1) {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }
        if (str_starts_with($allowedType->value, 'image/') && function_exists('getimagesizefromstring')) {
            $dims = getimagesizefromstring($contents);
            if (is_array($dims) && ($dims[0] > 8192 || $dims[1] > 8192)) {
                throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
            }
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $allowedType->extension();
        $subdir = $this->siteContext !== null ? trim($this->siteContext->uploadSubdir(), '/') : '';
        $relativePath = $subdir !== '' ? $subdir . '/' . $randomName : $randomName;
        $destination = $this->fileConfig->path(FileConfig::UPLOAD_DIR, $relativePath);
        $this->fileLoader->writeFile($destination, $contents);

        return [
            'filename' => $relativePath,
            'mime' => $allowedType->value,
            'size' => strlen($contents),
        ];
    }

    private function assertSafeClientFilename(string $filename): void
    {
        if (
            $filename === ''
            || str_contains($filename, '..')
            || str_contains($filename, '/')
            || str_contains($filename, '\\')
            || str_contains($filename, "\0")
        ) {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }

        $parts = explode('.', $filename);
        if (count($parts) < 2) {
            throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
        }

        $intermediateExtensions = array_slice($parts, 1, -1);
        $blocked = ['php', 'phtml', 'pht', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'inc', 'htaccess', 'user', 'ini', 'sh', 'cgi', 'pl', 'py', 'exe', 'asp', 'aspx', 'jsp', 'js', 'html', 'htm', 'xhtml', 'xml', 'svg', 'swf'];
        foreach ($intermediateExtensions as $part) {
            $lower = strtolower($part);
            if (in_array($lower, $blocked, true)) {
                throw new UploadException(LangKey::ERROR_UPLOAD_INVALID);
            }
        }
    }

    private function detectMime(string $bytes): string
    {
        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return AllowedFileType::PNG->value;
        }
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return AllowedFileType::JPEG->value;
        }
        if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
            return AllowedFileType::WEBP->value;
        }
        if (str_starts_with($bytes, '%PDF-')) {
            return AllowedFileType::PDF->value;
        }

        if (class_exists(finfo::class)) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($bytes);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }

        return '';
    }
}
