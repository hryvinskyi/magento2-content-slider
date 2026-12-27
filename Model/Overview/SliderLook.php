<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSlider\Model\Showing\Standings;
use Hryvinskyi\ContentSlider\Model\Showing\StoreDays;
use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOutcome;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderLeavingInterface;
use Hryvinskyi\ContentSliderApi\Api\PlacePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderLookInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderUsesInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Works out what visitors see where a slider stood
 *
 * Only those who see the slider now are asked about: for the others nothing changes.
 */
class SliderLook implements SliderLookInterface
{
    private const DEFAULT_SCOPE = 0;

    /**
     * @param SliderStoreInterface $sliders
     * @param PlaceStoreInterface $orders
     * @param Standings $standings
     * @param PlacePoolInterface $places
     * @param SliderUsesInterface $uses
     * @param StoreDays $days
     * @param OverviewFactoryInterface $answers
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly PlaceStoreInterface $orders,
        private readonly Standings $standings,
        private readonly PlacePoolInterface $places,
        private readonly SliderUsesInterface $uses,
        private readonly StoreDays $days,
        private readonly OverviewFactoryInterface $answers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function beforeDelete(int $sliderId, ?string $day = null): SliderLeavingInterface
    {
        $known = [];
        foreach ($this->sliders->getAll() as $slider) {
            $known[$slider->getId()] = $slider;
        }
        $leaving = $known[$sliderId] ?? throw NoSuchEntityException::singleField('id', $sliderId);
        $today = $day ?? $this->days->today(self::DEFAULT_SCOPE);

        return $this->answers->leaving(
            $leaving,
            array_map(fn (string $place): PlaceAfterInterface => $this->after(
                $place,
                array_values(array_filter(array_map(
                    static fn (int $id): ?SliderInterface => $known[$id] ?? null,
                    $this->orders->getOrder($place)
                ))),
                $leaving,
                $today
            ), $leaving->getPlaces()),
            $this->uses->ofSlider($leaving->getCode())
        );
    }

    /**
     * Get what a place shows without a slider
     *
     * @param string $place
     * @param list<SliderInterface> $sliders all that stand there now
     * @param SliderInterface $leaving
     * @param string $today
     * @return PlaceAfterInterface
     */
    private function after(
        string $place,
        array $sliders,
        SliderInterface $leaving,
        string $today
    ): PlaceAfterInterface {
        $offered = $this->places->has($place) ? $this->places->get($place) : null;
        $audience = $this->standings->audienceOf($leaving, $sliders, $today);
        if ($audience === []) {
            return $this->answers->placeAfter($place, $offered, PlaceOutcome::Same, null, null);
        }
        $rest = array_values(array_filter(
            $sliders,
            static fn (SliderInterface $slider): bool => $slider->getId() !== $leaving->getId()
        ));
        foreach ([$today, ...$this->daysToCome($rest, $today)] as $day) {
            $next = $this->standings->shownTo($audience, $rest, $day);
            if ($next !== null) {
                return $day === $today
                    ? $this->answers->placeAfter($place, $offered, PlaceOutcome::Another, $next, null)
                    : $this->answers->placeAfter($place, $offered, PlaceOutcome::Later, $next, $day);
            }
        }

        return $this->answers->placeAfter($place, $offered, PlaceOutcome::Empty, null, null);
    }

    /**
     * Get the first days of sliders that are still to come, the soonest first
     *
     * @param list<SliderInterface> $sliders
     * @param string $today
     * @return list<string>
     */
    private function daysToCome(array $sliders, string $today): array
    {
        $days = array_filter(
            array_map(static fn (SliderInterface $slider): ?string => $slider->getPeriod()->getFrom(), $sliders),
            static fn (?string $day): bool => $day !== null && $day > $today
        );
        sort($days);

        return $days;
    }
}
