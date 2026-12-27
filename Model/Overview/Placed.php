<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;

/**
 * A rank among the sliders of a place
 */
class Placed implements PlacedInterface
{
    /**
     * @param string $placeCode
     * @param list<SliderInterface> $sliders all that stand there
     * @param int $number
     * @param PlaceInterface|null $place
     */
    public function __construct(
        private readonly string $placeCode,
        private readonly array $sliders,
        private readonly int $number,
        private readonly ?PlaceInterface $place = null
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
    public function getNumber(): int
    {
        return $this->number;
    }

    /**
     * @inheritDoc
     */
    public function getCount(): int
    {
        return count($this->sliders);
    }

    /**
     * @inheritDoc
     */
    public function getPrevious(): ?SliderInterface
    {
        return $this->sliders[$this->number - 2] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function getNext(): ?SliderInterface
    {
        return $this->sliders[$this->number] ?? null;
    }
}
