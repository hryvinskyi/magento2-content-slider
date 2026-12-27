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
 * Creates the answers of sources
 */
interface SourceAnswerFactoryInterface
{
    /**
     * Create an answer
     *
     * @param list<MappedItemInterface> $items as the slider shows them
     * @param ItemListInterface $found as the source gave them
     * @return SourceAnswerInterface
     */
    public function create(array $items, ItemListInterface $found): SourceAnswerInterface;
}
