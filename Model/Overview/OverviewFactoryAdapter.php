<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOutcome;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderLeavingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderLeavingInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;
use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;

/**
 * Creates what is told through the factories Magento generates
 */
class OverviewFactoryAdapter implements OverviewFactoryInterface
{
    /**
     * @param PlacedInterfaceFactory $placed
     * @param SliderRowInterfaceFactory $rows
     * @param PlaceAfterInterfaceFactory $placesAfter
     * @param SliderLeavingInterfaceFactory $leaving
     */
    public function __construct(
        private readonly PlacedInterfaceFactory $placed,
        private readonly SliderRowInterfaceFactory $rows,
        private readonly PlaceAfterInterfaceFactory $placesAfter,
        private readonly SliderLeavingInterfaceFactory $leaving
    ) {
    }

    /**
     * @inheritDoc
     */
    public function placed(string $placeCode, ?PlaceInterface $place, array $sliders, int $number): PlacedInterface
    {
        return $this->placed->create([
            'placeCode' => $placeCode,
            'sliders' => $sliders,
            'number' => $number,
            'place' => $place,
        ]);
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
        return $this->rows->create([
            'slider' => $slider,
            'state' => $state,
            'pictures' => $pictures,
            'waitingDays' => $waitingDays,
            'places' => $places,
            'pages' => $pages,
            'stateDay' => $stateDay,
            'itemCount' => $itemCount,
        ]);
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
        return $this->placesAfter->create([
            'placeCode' => $placeCode,
            'outcome' => $outcome,
            'place' => $place,
            'slider' => $slider,
            'day' => $day,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function leaving(SliderInterface $slider, array $places, array $pages): SliderLeavingInterface
    {
        return $this->leaving->create(['slider' => $slider, 'places' => $places, 'pages' => $pages]);
    }
}
