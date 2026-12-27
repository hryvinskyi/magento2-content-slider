<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOutcome;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderLeavingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;
use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;

/**
 * Creates what is told about the sliders of the shop
 */
interface OverviewFactoryInterface
{
    /**
     * Create where a slider stands in a place
     *
     * @param string $placeCode
     * @param PlaceInterface|null $place
     * @param list<SliderInterface> $sliders all that stand there
     * @param int $number the rank of the slider among them, from 1
     * @return PlacedInterface
     */
    public function placed(string $placeCode, ?PlaceInterface $place, array $sliders, int $number): PlacedInterface;

    /**
     * Create a row of the list
     *
     * @param SliderInterface $slider
     * @param StandingState $state
     * @param string|null $stateDay `Y-m-d`
     * @param list<ItemPictureInterface> $pictures
     * @param int|null $itemCount
     * @param list<string> $waitingDays `Y-m-d`
     * @param list<PlacedInterface> $places
     * @param list<PageUseInterface> $pages
     * @return SliderRowInterface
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
    ): SliderRowInterface;

    /**
     * Create what becomes of a place
     *
     * @param string $placeCode
     * @param PlaceInterface|null $place
     * @param PlaceOutcome $outcome
     * @param SliderInterface|null $slider
     * @param string|null $day `Y-m-d`
     * @return PlaceAfterInterface
     */
    public function placeAfter(
        string $placeCode,
        ?PlaceInterface $place,
        PlaceOutcome $outcome,
        ?SliderInterface $slider,
        ?string $day
    ): PlaceAfterInterface;

    /**
     * Create what goes with a slider
     *
     * @param SliderInterface $slider
     * @param list<PlaceAfterInterface> $places
     * @param list<PageUseInterface> $pages
     * @return SliderLeavingInterface
     */
    public function leaving(SliderInterface $slider, array $places, array $pages): SliderLeavingInterface;
}
