<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderLeavingInterface;

/**
 * A slider with what changes when it is deleted
 */
class SliderLeaving implements SliderLeavingInterface
{
    /**
     * @param SliderInterface $slider
     * @param list<PlaceAfterInterface> $places
     * @param list<PageUseInterface> $pages
     */
    public function __construct(
        private readonly SliderInterface $slider,
        private readonly array $places,
        private readonly array $pages
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getSlider(): SliderInterface
    {
        return $this->slider;
    }

    /**
     * @inheritDoc
     */
    public function getPlaces(): array
    {
        return $this->places;
    }

    /**
     * @inheritDoc
     */
    public function getPages(): array
    {
        return $this->pages;
    }
}
