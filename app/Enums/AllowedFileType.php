<?php

declare(strict_types=1);

namespace App\Enums;

enum AllowedFileType: string
{
    case PNG = 'image/png';
    case JPEG = 'image/jpeg';
    case WEBP = 'image/webp';
    case PDF = 'application/pdf';
    case TXT = 'text/plain';

    public function extension(): string
    {
        return match ($this) {
            self::PNG => 'png',
            self::JPEG => 'jpg',
            self::WEBP => 'webp',
            self::PDF => 'pdf',
            self::TXT => 'txt',
        };
    }

    public function allowedExtensions(): array
    {
        return match ($this) {
            self::PNG => ['png'],
            self::JPEG => ['jpg', 'jpeg'],
            self::WEBP => ['webp'],
            self::PDF => ['pdf'],
            self::TXT => ['txt'],
        };
    }
    public function label(): string
    {
        return $this->value;
    }
}
