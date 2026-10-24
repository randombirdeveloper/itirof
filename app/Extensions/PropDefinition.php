<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Enums\PropType;

final readonly class PropDefinition
{
    public function __construct(
        public string $name,
        public PropType $type,
        public string $label,
        public bool $required = false,
        public mixed $default = null,
        public array $options = [],
        public ?string $source = null,
        public bool $translatable = false,
        public ?int $max = null,
    ) {}

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type->value,
            'label' => $this->label,
            'required' => $this->required,
            'default' => $this->default,
            'options' => $this->options,
            'source' => $this->source,
            'translatable' => $this->translatable,
            'max' => $this->max,
        ];
    }

    public static function fromArray(array $data): self
    {
        $typeVal = is_string($data['type'] ?? null) ? $data['type'] : PropType::STRING->value;
        $options = is_array($data['options'] ?? null)
            ? array_values(array_filter($data['options'], 'is_string'))
            : [];

        return new self(
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            type: PropType::tryFrom($typeVal) ?? PropType::STRING,
            label: is_string($data['label'] ?? null) ? $data['label'] : '',
            required: ($data['required'] ?? false) === true,
            default: $data['default'] ?? null,
            options: $options,
            source: is_string($data['source'] ?? null) && $data['source'] !== '' ? $data['source'] : null,
            translatable: ($data['translatable'] ?? false) === true,
            max: is_int($data['max'] ?? null) ? $data['max'] : null,
        );
    }
}
