<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOutcome;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;

/**
 * A place with who comes after a slider that leaves
 */
class PlaceAfter implements PlaceAfterInterface
{
    /**
     * @param string $placeCode
     * @param PlaceOutcome $outcome
     * @param PlaceInterface|null $place
     * @param SliderInterface|null $slider
     * @param string|null $day
     */
    public function __construct(
        private readonly string $placeCode,
        private readonly PlaceOutcome $outcome,
        private readonly ?PlaceInterface $place = null,
        private readonly ?SliderInterface $slider = null,
        private readonly ?string $day = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getPlaceCode(): string
    {
        return $this->placeCode;
    }

    /**
     * @inheritDoc
     */
    public function getPlace(): ?PlaceInterface
    {
        return $this->place;
    }

    /**
     * @inheritDoc
     */
    public function getOutcome(): PlaceOutcome
    {
        return $this->outcome;
    }

    /**
     * @inheritDoc
     */
    public function getSlider(): ?SliderInterface
    {
        return $this->slider;
    }

    /**
     * @inheritDoc
     */
    public function getDay(): ?string
    {
        return $this->day;
    }
}
