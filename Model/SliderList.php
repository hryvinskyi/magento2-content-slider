<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model;

use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;

/**
 * Lists what the shop has
 */
class SliderList implements SliderListInterface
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
     * @inheritDoc
     */
    public function getAll(): array
    {
        return $this->sliders->getAll();
    }

    /**
     * @inheritDoc
     */
    public function getOrder(string $place): array
    {
        return $this->places->getOrder($place);
    }
}
