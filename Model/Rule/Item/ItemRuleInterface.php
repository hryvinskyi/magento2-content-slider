<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule\Item;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * Something that has to be so for one item
 */
interface ItemRuleInterface
{
    /**
     * Get what is wrong
     *
     * @param SliderItemInterface $item
     * @param int $number from 1
     * @return ProblemInterface|null
     */
    public function check(SliderItemInterface $item, int $number): ?ProblemInterface;
}
