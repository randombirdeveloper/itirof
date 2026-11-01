<?php

declare(strict_types=1);

namespace App\Cache;

final readonly class RevalidationEntry
{
    public function __construct(
        public int $stamp,
        public int $checked,
        public array $data,
    ) {}

    public static function tryFrom(mixed $raw): ?self
    {
        if (!is_array($raw)) {
            return null;
        }
        $stamp = $raw['stamp'] ?? null;
        $checked = $raw['checked'] ?? null;
        $data = $raw['data'] ?? null;

        return is_int($stamp) && is_int($checked) && is_array($data) ? new self($stamp, $checked, $data) : null;
    }

    public function renewed(int $now): self
    {
        return new self($this->stamp, $now, $this->data);
    }

    public function toArray(): array
    {
        return ['stamp' => $this->stamp, 'checked' => $this->checked, 'data' => $this->data];
    }
}
