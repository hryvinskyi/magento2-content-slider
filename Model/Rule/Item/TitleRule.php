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
 * An item with a button has a title in every store view that shows the button
 */
class TitleRule implements ItemRuleInterface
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
        $title = $item->getTitle();
        $button = $item->getButton();
        foreach ([0, ...array_keys($title->getOwn() + $button->getOwn())] as $storeId) {
            if (trim($button->forStore($storeId)) !== '' && trim($title->forStore($storeId)) === '') {
                return $this->problems->problem(
                    ProblemInterface::TITLE_MISSING,
                    'title',
                    (string) __('An item with a button needs a title: it is what a screen reader reads first.'),
                    $number,
                    $storeId
                );
            }
        }

        return null;
    }
}
