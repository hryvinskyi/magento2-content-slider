<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingState;

/**
 * Says whether a slider can be shown, and what keeps it from that
 */
class Fit
{
    /**
     * Get what keeps a slider from everybody on a day
     *
     * @param SliderInterface $slider
     * @param string $day `Y-m-d`
     * @return StandingState|null `Off`, `Waits` or `Over`; null when nothing does
     */
    public function reason(SliderInterface $slider, string $day): ?StandingState
    {
        if (!$slider->isOn()) {
            return StandingState::Off;
        }
        $from = $slider->getPeriod()->getFrom();
        if ($from !== null && $day < $from) {
            return StandingState::Waits;
        }
        $until = $slider->getPeriod()->getUntil();

        return $until !== null && $until < $day ? StandingState::Over : null;
    }

    /**
     * Get what keeps a slider from one visitor on a day
     *
     * @param SliderInterface $slider
     * @param int $storeId
     * @param int $customerGroupId
     * @param string $day `Y-m-d`
     * @return StandingState|null null when nothing does
     */
    public function reasonFor(
        SliderInterface $slider,
        int $storeId,
        int $customerGroupId,
        string $day
    ): ?StandingState {
        $reason = $this->reason($slider, $day);
        if ($reason !== null) {
            return $reason;
        }
        if (!$this->isFor($slider->getStoreIds(), $storeId)) {
            return StandingState::OtherStoreView;
        }

        return $this->isFor($slider->getCustomerGroupIds(), $customerGroupId) ? null : StandingState::OtherCustomers;
    }

    /**
     * Get the first of some sliders that a visitor can be shown
     *
     * @param list<SliderInterface> $sliders
     * @param int $storeId
     * @param int $customerGroupId
     * @param string $day `Y-m-d`
     * @return SliderInterface|null
     */
    public function first(array $sliders, int $storeId, int $customerGroupId, string $day): ?SliderInterface
    {
        foreach ($sliders as $slider) {
            if ($this->reasonFor($slider, $storeId, $customerGroupId, $day) === null) {
                return $slider;
            }
        }

        return null;
    }

    /**
     * Get the day a reason speaks of
     *
     * @param SliderInterface $slider
     * @param StandingState|null $reason
     * @return string|null `Y-m-d`: the first day of one that waits, the first day without one that is over
     */
    public function dayOf(SliderInterface $slider, ?StandingState $reason): ?string
    {
        return match ($reason) {
            StandingState::Waits => $slider->getPeriod()->getFrom(),
            StandingState::Over => gmdate('Y-m-d', (int) strtotime($slider->getPeriod()->getUntil() . ' +1 day UTC')),
            default => null,
        };
    }

    /**
     * Whether one is among those something is for
     *
     * @param list<int>|null $ids null for everybody
     * @param int $id
     * @return bool
     */
    private function isFor(?array $ids, int $id): bool
    {
        return $ids === null || in_array($id, $ids, true);
    }
}
