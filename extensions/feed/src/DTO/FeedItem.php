<?php

declare(strict_types=1);

namespace Extensions\Feed\DTO;

final readonly class FeedItem
{
    public function __construct(
        public string $id,
        public string $title,
        public string $url,
        public string $content,
        public string $publishedAt,
        public ?string $author = null,
        public ?string $imageUrl = null,
        public ?string $language = null,
    ) {}

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'url' => $this->url,
            'content' => $this->content,
            'published_at' => $this->publishedAt,
            'author' => $this->author,
            'image_url' => $this->imageUrl,
            'language' => $this->language,
        ];
    }
}
