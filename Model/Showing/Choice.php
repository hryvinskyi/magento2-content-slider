<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\Data\ChoiceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;

/**
 * A slider, or none, for a day
 */
class Choice implements ChoiceInterface
{
    /**
     * @param string $day
     * @param SliderInterface|null $slider
     * @param int|null $nextChange
     */
    public function __construct(
        private readonly string $day,
        private readonly ?SliderInterface $slider = null,
        private readonly ?int $nextChange = null
    ) {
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
    public function getDay(): string
    {
        return $this->day;
    }

    /**
     * @inheritDoc
     */
    public function getNextChange(): ?int
    {
        return $this->nextChange;
    }
}
