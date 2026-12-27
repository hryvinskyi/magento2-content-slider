<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Overview\OverviewFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Overview\Placed;
use Hryvinskyi\ContentSlider\Model\Overview\PlaceAfter;
use Hryvinskyi\ContentSlider\Model\Overview\SliderLeaving;
use Hryvinskyi\ContentSlider\Model\Overview\SliderRow;
use Hryvinskyi\ContentSlider\Model\Showing\Choice;
use Hryvinskyi\ContentSlider\Model\Showing\ShowingFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Showing\Standing;
use Hryvinskyi\ContentSliderApi\Api\Data\ChoiceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOutcome;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderLeavingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;
use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;

/**
 * Creates the answers about places without the container
 */
class PlainAnswerFactory implements ShowingFactoryInterface, OverviewFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function choice(string $day, ?SliderInterface $slider, ?int $nextChange): ChoiceInterface
    {
        return new Choice($day, $slider, $nextChange);
    }

    /**
     * @inheritDoc
     */
    public function standing(
        SliderInterface $slider,
        StandingState $state,
        ?string $day,
        bool $takesPlace
    ): StandingInterface {
        return new Standing($slider, $state, $takesPlace, $day);
    }

    /**
     * @inheritDoc
     */
    public function placed(string $placeCode, ?PlaceInterface $place, array $sliders, int $number): PlacedInterface
    {
        return new Placed($placeCode, $sliders, $number, $place);
    }

    /**
     * @inheritDoc
     */
    public function row(
        SliderInterface $slider,
        StandingState $state,
        ?string $stateDay,
        array $pictures,
        ?int $itemCount,
        array $waitingDays,
        array $places,
        array $pages
    ): SliderRowInterface {
        return new SliderRow($slider, $state, $pictures, $waitingDays, $places, $pages, $stateDay, $itemCount);
    }

    /**
     * @inheritDoc
     */
    public function placeAfter(
        string $placeCode,
        ?PlaceInterface $place,
        PlaceOutcome $outcome,
        ?SliderInterface $slider,
        ?string $day
    ): PlaceAfterInterface {
        return new PlaceAfter($placeCode, $outcome, $place, $slider, $day);
    }

    /**
     * @inheritDoc
     */
    public function leaving(SliderInterface $slider, array $places, array $pages): SliderLeavingInterface
    {
        return new SliderLeaving($slider, $places, $pages);
    }
}
