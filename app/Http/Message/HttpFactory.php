<?php

declare(strict_types=1);

namespace App\Http\Message;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Message\UriInterface;

final class HttpFactory implements
    ResponseFactoryInterface,
    ServerRequestFactoryInterface,
    StreamFactoryInterface,
    UploadedFileFactoryInterface,
    UriFactoryInterface
{
    public function createResponse(int $code = 200, string $reasonPhrase = ''): ResponseInterface
    {
        return new Response($code, [], null, $reasonPhrase);
    }

    public function createServerRequest(string $method, $uri, array $serverParams = []): ServerRequestInterface
    {
        $resolvedUri = $uri instanceof UriInterface ? $uri : new Uri((string) $uri);

        return new ServerRequest($method, $resolvedUri, [], null, $serverParams);
    }

    public function createStream(string $content = ''): StreamInterface
    {
        return new Stream($content);
    }

    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        $content = is_file($filename) ? (string) file_get_contents($filename) : '';

        return new Stream($content);
    }

    public function createStreamFromResource($resource): StreamInterface
    {
        $content = is_resource($resource) ? (string) stream_get_contents($resource) : '';

        return new Stream($content);
    }

    public function createUploadedFile(
        StreamInterface $stream,
        ?int $size = null,
        int $error = UPLOAD_ERR_OK,
        ?string $clientFilename = null,
        ?string $clientMediaType = null,
    ): UploadedFileInterface {
        return new UploadedFile($stream, $size, $error, $clientFilename, $clientMediaType);
    }

    public function createUri(string $uri = ''): UriInterface
    {
        return new Uri($uri);
    }

    public static function fromGlobals(): ServerRequestInterface
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD'])
            ? $_SERVER['REQUEST_METHOD']
            : 'GET';
        $rawUri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? $_SERVER['REQUEST_URI']
            : '/';
        $uriParts = parse_url($rawUri);
        $path = is_array($uriParts) && isset($uriParts['path']) ? '/' . ltrim($uriParts['path'], '/') : '/';
        $query = is_array($uriParts) && isset($uriParts['query']) && $uriParts['query'] !== '' ? '?' . $uriParts['query'] : '';
        $host = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== ''
            ? $_SERVER['HTTP_HOST']
            : 'localhost';
        $scheme = isset($_SERVER['HTTPS']) && is_string($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off'
            ? 'https'
            : 'http';
        $uriString = $scheme . '://' . $host . $path . $query;

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (!is_string($key) || !is_scalar($value)) {
                continue;
            }
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace('_', '-', strtolower(substr($key, 5)));
                $headers[$name] = (string) $value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = str_replace('_', '-', strtolower($key));
                $headers[$name] ??= (string) $value;
            }
        }

        $rawBody = (string) file_get_contents('php://input', false, null, 0, 2_097_152);
        $parsedBody = $_POST !== [] ? $_POST : null;
        if ($parsedBody === null && $rawBody !== '' && str_contains(strtolower($headers['content-type'] ?? ''), 'application/json')) {
            $decoded = json_decode($rawBody, true, 64);
            if (is_array($decoded)) {
                $parsedBody = $decoded;
            }
        }

        return new ServerRequest(
            $method,
            new Uri($uriString),
            $headers,
            new Stream($rawBody),
            $_SERVER,
            $_COOKIE,
            $_GET,
            self::normalizeUploadedFiles($_FILES),
            $parsedBody,
        );
    }

    private static function normalizeUploadedFiles(array $files): array
    {
        $normalized = [];
        foreach ($files as $key => $value) {
            if ($value instanceof UploadedFileInterface) {
                $normalized[$key] = $value;
                continue;
            }
            if (!is_array($value)) {
                continue;
            }
            if (isset($value['error'])) {
                $normalized[$key] = self::marshalUploadedFileTree(
                    $value['tmp_name'] ?? '',
                    $value['size'] ?? null,
                    $value['error'],
                    $value['name'] ?? null,
                    $value['type'] ?? null,
                );
                continue;
            }
            $normalized[$key] = self::normalizeUploadedFiles($value);
        }

        return $normalized;
    }

    private static function marshalUploadedFileTree(
        mixed $tmpName,
        mixed $size,
        mixed $error,
        mixed $name,
        mixed $type,
    ): UploadedFileInterface|array {
        if (is_array($error)) {
            $tree = [];
            foreach ($error as $subKey => $subError) {
                $tree[$subKey] = self::marshalUploadedFileTree(
                    is_array($tmpName) ? ($tmpName[$subKey] ?? '') : '',
                    is_array($size) ? ($size[$subKey] ?? null) : null,
                    $subError,
                    is_array($name) ? ($name[$subKey] ?? null) : null,
                    is_array($type) ? ($type[$subKey] ?? null) : null,
                );
            }

            return $tree;
        }

        $errorCode = is_int($error) ? $error : (is_numeric($error) ? (int) $error : UPLOAD_ERR_NO_FILE);
        $content = $errorCode === UPLOAD_ERR_OK && is_string($tmpName) && $tmpName !== '' && is_file($tmpName)
            ? (string) file_get_contents($tmpName)
            : '';

        return new UploadedFile(
            new Stream($content),
            is_int($size) ? $size : (is_numeric($size) ? (int) $size : null),
            $errorCode,
            is_string($name) && $name !== '' ? $name : null,
            is_string($type) && $type !== '' ? $type : null,
        );
    }
}
