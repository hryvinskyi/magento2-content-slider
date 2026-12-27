<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Picture;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderCutsInterface;

/**
 * Stands in while no module cuts pictures: a page is sent the originals
 */
class NoCuts implements SliderCutsInterface
{
    /**
     * @inheritDoc
     */
    public function cut(SliderInterface $slider): void
    {
        // There is nothing to cut with.
    }
}
