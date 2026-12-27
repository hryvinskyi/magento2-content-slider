<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderCodesInterface;

/**
 * Makes of what a person sent the next state of a slider
 */
class Preparation
{
    /**
     * @param SliderCodesInterface $codes
     * @param SavedTexts $texts
     */
    public function __construct(private readonly SliderCodesInterface $codes, private readonly SavedTexts $texts)
    {
    }

    /**
     * Get the slider as it would be written
     *
     * @param SliderInterface $slider
     * @param SliderInterface|null $stored as the shop has it; null for a new one
     * @return SliderInterface
     */
    public function of(SliderInterface $slider, ?SliderInterface $stored): SliderInterface
    {
        $next = $stored === null
            ? $slider->beginning($this->codes->fromName($slider->getName()))
            : $slider->following($stored);

        return $this->texts->clean($next, $stored);
    }
}
