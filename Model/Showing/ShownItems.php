<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\ShownItemsInterface;

/**
 * Picks the own items of a slider by a day
 */
class ShownItems implements ShownItemsInterface
{
    /**
     * @inheritDoc
     */
    public function of(SliderInterface $slider, string $day): array
    {
        if ($slider->getSourceCode() !== SliderInterface::SOURCE_CUSTOM) {
            return [];
        }

        return array_values(array_filter(
            $slider->getItems(),
            static fn (SliderItemInterface $item): bool => $item->isShown()
                && ($item->getPeriod()->getFrom() ?? $day) <= $day
                && $day <= ($item->getPeriod()->getUntil() ?? $day)
        ));
    }
}
