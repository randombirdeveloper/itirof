<?php

declare(strict_types=1);

namespace App\Http\Message;

use Psr\Http\Message\StreamInterface;
use RuntimeException;

final class Stream implements StreamInterface
{
    private string $buffer;
    private int $position = 0;
    private bool $closed = false;

    public function __construct(string $content = '')
    {
        $this->buffer = $content;
    }

    public function __toString(): string
    {
        return $this->closed ? '' : $this->buffer;
    }

    public function close(): void
    {
        $this->closed = true;
        $this->buffer = '';
        $this->position = 0;
    }

    public function detach(): mixed
    {
        $this->close();

        return null;
    }

    public function getSize(): ?int
    {
        return $this->closed ? null : strlen($this->buffer);
    }

    public function tell(): int
    {
        if ($this->closed) {
            throw new RuntimeException();
        }

        return $this->position;
    }

    public function eof(): bool
    {
        return $this->closed || $this->position >= strlen($this->buffer);
    }

    public function isSeekable(): bool
    {
        return !$this->closed;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        if ($this->closed) {
            throw new RuntimeException();
        }
        $length = strlen($this->buffer);
        $target = match ($whence) {
            SEEK_SET => $offset,
            SEEK_CUR => $this->position + $offset,
            SEEK_END => $length + $offset,
            default => -1,
        };
        if ($target < 0) {
            throw new RuntimeException();
        }
        $this->position = $target;
    }

    public function rewind(): void
    {
        $this->seek(0);
    }

    public function isWritable(): bool
    {
        return !$this->closed;
    }

    public function write(string $string): int
    {
        if ($this->closed) {
            throw new RuntimeException();
        }
        $before = substr($this->buffer, 0, $this->position);
        $after = substr($this->buffer, $this->position + strlen($string));
        $this->buffer = $before . $string . $after;
        $written = strlen($string);
        $this->position += $written;

        return $written;
    }

    public function isReadable(): bool
    {
        return !$this->closed;
    }

    public function read(int $length): string
    {
        if ($this->closed || $length < 0) {
            throw new RuntimeException();
        }
        if ($length === 0) {
            return '';
        }
        $chunk = substr($this->buffer, $this->position, $length);
        $this->position += strlen($chunk);

        return $chunk;
    }

    public function getContents(): string
    {
        if ($this->closed) {
            throw new RuntimeException();
        }
        $rest = substr($this->buffer, $this->position);
        $this->position = strlen($this->buffer);

        return $rest;
    }

    public function getMetadata(?string $key = null): mixed
    {
        $meta = ['seekable' => !$this->closed, 'eof' => $this->eof()];
        if ($key === null) {
            return $meta;
        }

        return $meta[$key] ?? null;
    }
}
