<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupportRegistryInterface
{
    public function has(string $id): bool;

    public function get(string $id): object;

    public function registered(): array;

    public function sanitizer(): SanitizerInterface;

    public function localizedDate(): LocalizedDateInterface;

    public function uploader(): UploaderInterface;

    public function seo(): SeoInterface;

    public function slugger(): SluggerInterface;

    public function formatter(): FormatterInterface;

    public function httpClient(): HttpClientInterface;

    public function redirectGuard(): RedirectGuardInterface;
}
