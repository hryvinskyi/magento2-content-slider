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
use Hryvinskyi\ContentSliderApi\Api\VisitorsInterface;

/**
 * Compares the sliders of a place: who sees which, and what keeps the others back
 *
 * The sliders are always given in the order of the place.
 */
class Standings
{
    /**
     * @param Fit $fit
     * @param VisitorsInterface $visitors
     * @param ShowingFactoryInterface $answers
     */
    public function __construct(
        private readonly Fit $fit,
        private readonly VisitorsInterface $visitors,
        private readonly ShowingFactoryInterface $answers
    ) {
    }

    /**
     * Get how each slider stands for one visitor
     *
     * @param list<SliderInterface> $sliders
     * @param int $storeId
     * @param int $customerGroupId
     * @param string $day `Y-m-d`
     * @return list<StandingInterface>
     */
    public function forVisitor(array $sliders, int $storeId, int $customerGroupId, string $day): array
    {
        return $this->among($sliders, [['store' => $storeId, 'group' => $customerGroupId]], $day);
    }

    /**
     * Get how each slider stands for everybody who can come
     *
     * @param list<SliderInterface> $sliders
     * @param string $day `Y-m-d`
     * @return list<StandingInterface>
     */
    public function forEverybody(array $sliders, string $day): array
    {
        return $this->among($sliders, $this->visitors->getAll(), $day);
    }

    /**
     * Get who sees a slider
     *
     * @param SliderInterface $slider
     * @param list<SliderInterface> $sliders all of the place, this one too
     * @param string $day `Y-m-d`
     * @return list<array{store:int,group:int}>
     */
    public function audienceOf(SliderInterface $slider, array $sliders, string $day): array
    {
        return $this->thoseWhoSee($slider, $sliders, $this->visitors->getAll(), $day);
    }

    /**
     * Get the first slider that one of some visitors sees
     *
     * @param list<array{store:int,group:int}> $visitors
     * @param list<SliderInterface> $sliders
     * @param string $day `Y-m-d`
     * @return SliderInterface|null
     */
    public function shownTo(array $visitors, array $sliders, string $day): ?SliderInterface
    {
        foreach ($sliders as $slider) {
            if ($this->thoseWhoSee($slider, $sliders, $visitors, $day) !== []) {
                return $slider;
            }
        }

        return null;
    }

    /**
     * Get how each slider stands for some visitors together
     *
     * @param list<SliderInterface> $sliders
     * @param list<array{store:int,group:int}> $visitors
     * @param string $day
     * @return list<StandingInterface>
     */
    private function among(array $sliders, array $visitors, string $day): array
    {
        $standings = [];
        foreach ($sliders as $slider) {
            $state = $this->state($slider, $sliders, $visitors, $day);
            $stateDay = $this->fit->dayOf($slider, $state);
            $standings[] = $this->answers->standing(
                $slider,
                $state,
                $stateDay,
                $state === StandingState::Waits && $stateDay !== null
                    && $this->thoseWhoSee($slider, $sliders, $visitors, $stateDay) !== []
            );
        }

        return $standings;
    }

    /**
     * Get how one slider stands
     *
     * @param SliderInterface $slider
     * @param list<SliderInterface> $sliders
     * @param list<array{store:int,group:int}> $visitors
     * @param string $day
     * @return StandingState
     */
    private function state(SliderInterface $slider, array $sliders, array $visitors, string $day): StandingState
    {
        $reason = $this->fit->reason($slider, $day);
        if ($reason !== null) {
            return $reason;
        }
        if ($this->thoseWhoSee($slider, $sliders, $visitors, $day) !== []) {
            return StandingState::Shown;
        }
        $reasons = array_map(
            fn (array $visitor): ?StandingState => $this->fit->reasonFor(
                $slider,
                $visitor['store'],
                $visitor['group'],
                $day
            ),
            $visitors
        );
        if (in_array(null, $reasons, true)) {
            return StandingState::Behind;
        }

        return in_array(StandingState::OtherCustomers, $reasons, true)
            ? StandingState::OtherCustomers
            : StandingState::OtherStoreView;
    }

    /**
     * Get those of some visitors who are shown a slider
     *
     * @param SliderInterface $slider
     * @param list<SliderInterface> $sliders
     * @param list<array{store:int,group:int}> $visitors
     * @param string $day
     * @return list<array{store:int,group:int}>
     */
    private function thoseWhoSee(SliderInterface $slider, array $sliders, array $visitors, string $day): array
    {
        return array_values(array_filter(
            $visitors,
            fn (array $visitor): bool => $slider->getId()
                === $this->fit->first($sliders, $visitor['store'], $visitor['group'], $day)?->getId()
        ));
    }
}
