<?php

declare(strict_types=1);

namespace App\Http\Message;

use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\StreamInterface;

trait MessageTrait
{
    private string $protocolVersion = '1.1';
    private array $headers = [];
    private array $headerNames = [];
    private StreamInterface $body;

    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }

    public function withProtocolVersion(string $version): MessageInterface
    {
        $clone = clone $this;
        $clone->protocolVersion = $version;

        return $clone;
    }

    public function getHeaders(): array
    {
        $result = [];
        foreach ($this->headers as $name => $values) {
            if (!is_string($name) || !is_array($values)) {
                continue;
            }
            $strings = [];
            foreach ($values as $value) {
                if (is_string($value)) {
                    $strings[] = $value;
                }
            }
            $result[$name] = $strings;
        }

        return $result;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headerNames[strtolower($name)]);
    }

    public function getHeader(string $name): array
    {
        $normalized = strtolower($name);
        $original = $this->headerNames[$normalized] ?? null;
        if (!is_string($original)) {
            return [];
        }
        $values = $this->headers[$original] ?? [];
        if (!is_array($values)) {
            return [];
        }
        $strings = [];
        foreach ($values as $value) {
            if (is_string($value)) {
                $strings[] = $value;
            }
        }

        return $strings;
    }

    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    public function withHeader(string $name, $value): MessageInterface
    {
        $clone = clone $this;
        $clone->removeHeaderInternal($name);
        $clone->setHeaderInternal($name, $value);

        return $clone;
    }

    public function withAddedHeader(string $name, $value): MessageInterface
    {
        $clone = clone $this;
        $existing = $clone->getHeader($name);
        $clone->removeHeaderInternal($name);
        $clone->setHeaderInternal($name, array_merge($existing, $this->normalizeHeaderValue($value)));

        return $clone;
    }

    public function withoutHeader(string $name): MessageInterface
    {
        $clone = clone $this;
        $clone->removeHeaderInternal($name);

        return $clone;
    }

    public function getBody(): StreamInterface
    {
        return $this->body;
    }

    public function withBody(StreamInterface $body): MessageInterface
    {
        $clone = clone $this;
        $clone->body = $body;

        return $clone;
    }

    private function setHeaderInternal(string $name, mixed $value): void
    {
        $cleanName = str_replace(["\r", "\n", "\0"], '', trim($name));
        if ($cleanName === '') {
            return;
        }
        $normalized = strtolower($cleanName);
        $this->headerNames[$normalized] = $cleanName;
        $this->headers[$cleanName] = $this->normalizeHeaderValue($value);
    }

    private function removeHeaderInternal(string $name): void
    {
        $normalized = strtolower($name);
        $original = $this->headerNames[$normalized] ?? null;
        if (is_string($original)) {
            unset($this->headers[$original], $this->headerNames[$normalized]);
        }
    }

    private function normalizeHeaderValue(mixed $value): array
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $item) {
                if (is_scalar($item)) {
                    $result[] = str_replace(["\r", "\n", "\0"], '', (string) $item);
                }
            }

            return $result;
        }

        return is_scalar($value) ? [str_replace(["\r", "\n", "\0"], '', (string) $value)] : [];
    }
}
