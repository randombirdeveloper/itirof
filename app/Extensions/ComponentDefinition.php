<?php

declare(strict_types=1);

namespace App\Extensions;

final readonly class ComponentDefinition
{
    public function __construct(
        public string $name,
        public string $label,
        public string $view,
        public array $accepts = [],
        public array $props = [],
        public string $origin = 'theme',
    ) {}

    public function prop(string $name): ?PropDefinition
    {
        foreach ($this->props as $prop) {
            if ($prop instanceof PropDefinition && $prop->name === $name) {
                return $prop;
            }
        }

        return null;
    }

    public function acceptsComponent(string $childName): bool
    {
        return in_array('*', $this->accepts, true) || in_array($childName, $this->accepts, true);
    }

    public function toArray(): array
    {
        $props = [];
        foreach ($this->props as $prop) {
            if ($prop instanceof PropDefinition) {
                $props[] = $prop->toArray();
            }
        }

        return [
            'name' => $this->name,
            'label' => $this->label,
            'view' => $this->view,
            'accepts' => $this->accepts,
            'props' => $props,
            'origin' => $this->origin,
        ];
    }

    public static function fromArray(array $data): self
    {
        $accepts = is_array($data['accepts'] ?? null)
            ? array_values(array_filter($data['accepts'], 'is_string'))
            : [];
        $props = [];
        foreach (is_array($data['props'] ?? null) ? $data['props'] : [] as $rawProp) {
            if (is_array($rawProp)) {
                $props[] = PropDefinition::fromArray($rawProp);
            }
        }

        return new self(
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            label: is_string($data['label'] ?? null) ? $data['label'] : '',
            view: is_string($data['view'] ?? null) ? $data['view'] : '',
            accepts: $accepts,
            props: $props,
            origin: is_string($data['origin'] ?? null) && $data['origin'] !== '' ? $data['origin'] : 'theme',
        );
    }
}
