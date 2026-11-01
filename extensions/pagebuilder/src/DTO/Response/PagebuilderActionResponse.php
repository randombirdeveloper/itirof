<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\DTO\Response;

use App\Contracts\ResponseDtoInterface;

final readonly class PagebuilderActionResponse implements ResponseDtoInterface
{
    public function __construct(
        public string $action,
        public int $layoutId,
        public string $slot,
        public int $version,
        public ?string $nodeId = null,
        public ?int $publishedVersionId = null,
        public ?string $draftTreeJson = null,
    ) {}

    public function toArray(): array
    {
        $payload = [
            'action' => $this->action,
            'layout_id' => $this->layoutId,
            'slot' => $this->slot,
            'version' => $this->version,
            'node_id' => $this->nodeId,
            'published_version_id' => $this->publishedVersionId,
        ];
        if ($this->draftTreeJson !== null) {
            $payload['draft_tree_json'] = $this->draftTreeJson;
        }

        return $payload;
    }
}
