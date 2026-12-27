<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;

/**
 * A slider of a place with what keeps it from being shown
 */
class Standing implements StandingInterface
{
    /**
     * @param SliderInterface $slider
     * @param StandingState $state
     * @param bool $takesPlace
     * @param string|null $day
     */
    public function __construct(
        private readonly SliderInterface $slider,
        private readonly StandingState $state,
        private readonly bool $takesPlace,
        private readonly ?string $day = null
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
    public function getState(): StandingState
    {
        return $this->state;
    }

    /**
     * @inheritDoc
     */
    public function getDay(): ?string
    {
        return $this->day;
    }

    /**
     * @inheritDoc
     */
    public function takesPlace(): bool
    {
        return $this->takesPlace;
    }
}
