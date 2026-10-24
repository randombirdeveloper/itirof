<?php

declare(strict_types=1);

namespace Extensions\Pagebuilder\Services;

use App\Enums\PropType;
use App\Extensions\ComponentDefinition;
use App\Extensions\PropDefinition;
use Extensions\Pagebuilder\Enums\PagebuilderLang;
use Extensions\Pagebuilder\Enums\PagebuilderPrimitive;

final class PagebuilderPrimitives
{
    public const string ORIGIN = 'extension.pagebuilder';

    public const array WIDTH_CLASSES = [
        'narrow' => 'pb-container-narrow',
        'normal' => 'pb-container-normal',
        'wide' => 'pb-container-wide',
        'full' => 'pb-container-full',
    ];

    public const array GAP_CLASSES = [
        'none' => 'pb-gap-none',
        'sm' => 'pb-gap-sm',
        'md' => 'pb-gap-md',
        'lg' => 'pb-gap-lg',
    ];

    public const array ALLOWED_SPANS = [
        '12',
        '6',
        '4',
        '3',
    ];

    public const array ALLOWED_TAGS = [
        'section',
        'div',
        'article',
        'aside',
    ];

    public function definitions(): array
    {
        return [
            PagebuilderPrimitive::CONTAINER->value => $this->containerDefinition(),
            PagebuilderPrimitive::COLUMN->value => $this->columnDefinition(),
            PagebuilderPrimitive::ROW->value => $this->rowDefinition(),
            PagebuilderPrimitive::SECTION->value => $this->sectionDefinition(),
        ];
    }

    public static function widthClass(string $width): string
    {
        return self::WIDTH_CLASSES[$width] ?? self::WIDTH_CLASSES['normal'];
    }

    public static function gapClass(string $gap): string
    {
        return self::GAP_CLASSES[$gap] ?? self::GAP_CLASSES['md'];
    }

    public static function spanClass(string $span): string
    {
        return match ($span) {
            '12' => 'pb-col-12',
            '6' => 'pb-col-6',
            '4' => 'pb-col-4',
            '3' => 'pb-col-3',
            default => 'pb-col-12',
        };
    }

    public static function tagName(string $tag): string
    {
        return in_array($tag, self::ALLOWED_TAGS, true) ? $tag : 'section';
    }

    private function containerDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            name: PagebuilderPrimitive::CONTAINER->value,
            label: PagebuilderLang::COMPONENT_CONTAINER_LABEL->value,
            view: 'components/container.twig',
            accepts: ['*'],
            props: [
                'width' => new PropDefinition(
                    name: 'width',
                    type: PropType::ENUM,
                    label: PagebuilderLang::PROP_WIDTH_LABEL->value,
                    required: false,
                    default: 'normal',
                    options: array_keys(self::WIDTH_CLASSES),
                ),
            ],
            origin: self::ORIGIN,
        );
    }

    private function rowDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            name: PagebuilderPrimitive::ROW->value,
            label: PagebuilderLang::COMPONENT_ROW_LABEL->value,
            view: 'components/row.twig',
            accepts: [PagebuilderPrimitive::COLUMN->value],
            props: [
                'gap' => new PropDefinition(
                    name: 'gap',
                    type: PropType::ENUM,
                    label: PagebuilderLang::PROP_GAP_LABEL->value,
                    required: false,
                    default: 'md',
                    options: array_keys(self::GAP_CLASSES),
                ),
            ],
            origin: self::ORIGIN,
        );
    }

    private function columnDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            name: PagebuilderPrimitive::COLUMN->value,
            label: PagebuilderLang::COMPONENT_COLUMN_LABEL->value,
            view: 'components/column.twig',
            accepts: ['*'],
            props: [
                'span' => new PropDefinition(
                    name: 'span',
                    type: PropType::ENUM,
                    label: PagebuilderLang::PROP_SPAN_LABEL->value,
                    required: false,
                    default: '12',
                    options: self::ALLOWED_SPANS,
                ),
            ],
            origin: self::ORIGIN,
        );
    }

    private function sectionDefinition(): ComponentDefinition
    {
        return new ComponentDefinition(
            name: PagebuilderPrimitive::SECTION->value,
            label: PagebuilderLang::COMPONENT_SECTION_LABEL->value,
            view: 'components/section.twig',
            accepts: ['*'],
            props: [
                'tag' => new PropDefinition(
                    name: 'tag',
                    type: PropType::ENUM,
                    label: PagebuilderLang::PROP_TAG_LABEL->value,
                    required: false,
                    default: 'section',
                    options: self::ALLOWED_TAGS,
                ),
            ],
            origin: self::ORIGIN,
        );
    }
}
