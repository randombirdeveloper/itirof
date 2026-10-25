<?php

declare(strict_types=1);

namespace App\Http\Message;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class UploadedFile implements UploadedFileInterface
{
    private bool $moved = false;

    public function __construct(
        private readonly StreamInterface $stream,
        private readonly ?int $size = null,
        private readonly int $error = UPLOAD_ERR_OK,
        private readonly ?string $clientFilename = null,
        private readonly ?string $clientMediaType = null,
    ) {}

    public function getStream(): StreamInterface
    {
        if ($this->moved || $this->error !== UPLOAD_ERR_OK) {
            throw new RuntimeException();
        }

        return $this->stream;
    }

    public function moveTo(string $targetPath): void
    {
        if (
            $this->moved
            || $this->error !== UPLOAD_ERR_OK
            || $targetPath === ''
            || str_contains($targetPath, "\0")
            || preg_match('#(?:^|[/\\\\])\.\.(?:[/\\\\]|$)#', $targetPath) === 1
        ) {
            throw new RuntimeException();
        }

        $this->stream->rewind();
        file_put_contents($targetPath, (string) $this->stream, LOCK_EX);
        $this->moved = true;
    }

    public function getSize(): ?int
    {
        return $this->size ?? $this->stream->getSize();
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function getClientFilename(): ?string
    {
        return $this->clientFilename;
    }

    public function getClientMediaType(): ?string
    {
        return $this->clientMediaType;
    }
}
