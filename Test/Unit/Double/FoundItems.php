<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceQueryInterface;
use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainContent;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\PlainMappings;

/**
 * A source that finds what a test says; its fields are named after those of an item
 */
class FoundItems implements SourceInterface
{
    /**
     * @param array<string,string> $fields the kind of each field by its code
     * @param list<array<string,mixed>> $items the values of each item
     * @param string $type what the items stand for in the shop; '' for nothing
     * @param list<string> $withoutPicture names of what was left out for having no picture
     * @param int $more how many more were left out for the same reason
     */
    public function __construct(
        private readonly array $fields = [],
        private readonly array $items = [],
        private readonly string $type = '',
        private readonly array $withoutPicture = [],
        private readonly int $more = 0
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'found';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return 'Found';
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function getIcon(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 0;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getFields(): array
    {
        $fields = [];
        foreach ($this->fields as $code => $kind) {
            $fields[] = PlainContent::factory()->field($code, ucfirst($code), $kind);
        }

        return $fields;
    }

    /**
     * @inheritDoc
     */
    public function getUsualMapping(): FieldMappingInterface
    {
        $mappings = new PlainMappings();

        return $mappings->mapping(array_map($mappings->fromField(...), array_combine(
            array_keys($this->fields),
            array_keys($this->fields)
        )));
    }

    /**
     * @inheritDoc
     */
    public function getItems(SourceQueryInterface $query): ItemListInterface
    {
        $content = PlainContent::factory();
        $items = [];
        foreach ($this->items as $number => $values) {
            $items[] = $content->item(
                $values,
                $this->type === '' ? null : $content->reference($this->type, (string) $number)
            );
        }
        $count = count($this->withoutPicture) + $this->more;

        return $content->itemList($items, null, $count === 0 ? [] : [
            $content->leftOut('no_picture', 'Some have none.', $count, $this->withoutPicture),
        ]);
    }
}
