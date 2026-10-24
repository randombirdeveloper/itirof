<?php

declare(strict_types=1);

namespace App\Contracts;

use Psr\Http\Message\UploadedFileInterface;

interface UploaderInterface
{
    public function store(UploadedFileInterface $file, ?int $maxBytes = null): array;
}
