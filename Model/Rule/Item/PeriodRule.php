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
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;

/**
 * An item does not end before it begins
 */
class PeriodRule implements ItemRuleInterface
{
    /**
     * @param ProblemFactoryInterface $problems
     */
    public function __construct(private readonly ProblemFactoryInterface $problems)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderItemInterface $item, int $number): ?ProblemInterface
    {
        return $item->getPeriod()->isInOrder() ? null : $this->problems->problem(
            'days_reversed',
            'until',
            (string) __('The last day is before the first.'),
            $number
        );
    }
}
