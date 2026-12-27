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
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;

/**
 * Creates the answers about what is shown
 */
interface ShowingFactoryInterface
{
    /**
     * Create the answer for a visitor
     *
     * @param string $day `Y-m-d`
     * @param SliderInterface|null $slider
     * @param int|null $nextChange in seconds of Unix time
     * @return ChoiceInterface
     */
    public function choice(string $day, ?SliderInterface $slider, ?int $nextChange): ChoiceInterface;

    /**
     * Create how a slider stands in a place
     *
     * @param SliderInterface $slider
     * @param StandingState $state
     * @param string|null $day `Y-m-d`
     * @param bool $takesPlace
     * @return StandingInterface
     */
    public function standing(
        SliderInterface $slider,
        StandingState $state,
        ?string $day,
        bool $takesPlace
    ): StandingInterface;
}
