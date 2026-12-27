<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;

/**
 * Reads the sliders of a place in its order
 */
class PlaceSliders
{
    /**
     * @param SliderStoreInterface $sliders
     * @param PlaceStoreInterface $places
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly PlaceStoreInterface $places
    ) {
    }

    /**
     * Get the sliders that stand in a place
     *
     * @param string $place
     * @return list<SliderInterface>
     */
    public function of(string $place): array
    {
        return $this->sliders->findMany($this->places->getOrder($place));
    }
}
