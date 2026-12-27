<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Source;

use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SourceAnswerInterface;

/**
 * The items of a source, as it gave them and as a slider shows them
 */
class SourceAnswer implements SourceAnswerInterface
{
    /**
     * @param list<MappedItemInterface> $items
     * @param ItemListInterface $found
     */
    public function __construct(
        private readonly array $items,
        private readonly ItemListInterface $found
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @inheritDoc
     */
    public function getFound(): ItemListInterface
    {
        return $this->found;
    }
}
