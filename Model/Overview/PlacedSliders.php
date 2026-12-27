<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\PlacePoolInterface;

/**
 * Finds where all sliders of the shop stand, with one read for each place
 */
class PlacedSliders
{
    /**
     * @param PlaceStoreInterface $orders
     * @param PlacePoolInterface $places
     * @param OverviewFactoryInterface $answers
     */
    public function __construct(
        private readonly PlaceStoreInterface $orders,
        private readonly PlacePoolInterface $places,
        private readonly OverviewFactoryInterface $answers
    ) {
    }

    /**
     * Get the places of every slider that stands in one
     *
     * @param list<SliderInterface> $sliders all of the shop
     * @return array<int,list<PlacedInterface>> by the slider; those nobody offers any more come last
     */
    public function ofAll(array $sliders): array
    {
        $known = [];
        $used = [];
        foreach ($sliders as $slider) {
            $known[$slider->getId()] = $slider;
            $used = [...$used, ...$slider->getPlaces()];
        }
        $offered = $this->places->getAll();
        $codes = array_unique([...array_intersect(array_keys($offered), $used), ...$used]);

        $placed = [];
        foreach ($codes as $code) {
            $there = array_values(array_filter(array_map(
                static fn (int $id): ?SliderInterface => $known[$id] ?? null,
                $this->orders->getOrder($code)
            )));
            foreach ($there as $rank => $slider) {
                $placed[$slider->getId()][] = $this->answers->placed($code, $offered[$code] ?? null, $there, $rank + 1);
            }
        }

        return $placed;
    }
}
