<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * Tells when what is shown of some sliders can be another by a date of theirs or of their own items
 */
class NextChange
{
    /**
     * @param StoreDays $days
     */
    public function __construct(private readonly StoreDays $days)
    {
    }

    /**
     * Get the next moment at which one of the sliders changes in a store view
     *
     * @param list<SliderInterface> $sliders
     * @param int $storeId
     * @return int|null in seconds of Unix time; null when nothing is to come
     */
    public function of(array $sliders, int $storeId): ?int
    {
        $periods = [];
        foreach ($sliders as $slider) {
            if ($slider->isOn() && in_array($storeId, $slider->getStoreIds() ?? [$storeId], true)) {
                $periods[] = $slider->getPeriod();
                foreach ($this->itemsOf($slider) as $item) {
                    $periods[] = $item->getPeriod();
                }
            }
        }

        return $this->days->nextChange(
            $storeId,
            array_map(static fn (PeriodInterface $period): ?string => $period->getFrom(), $periods),
            array_map(static fn (PeriodInterface $period): ?string => $period->getUntil(), $periods)
        );
    }

    /**
     * Get the own items that are shown on some day
     *
     * @param SliderInterface $slider
     * @return list<SliderItemInterface>
     */
    private function itemsOf(SliderInterface $slider): array
    {
        return $slider->getSourceCode() !== SliderInterface::SOURCE_CUSTOM ? [] : array_values(array_filter(
            $slider->getItems(),
            static fn (SliderItemInterface $item): bool => $item->isShown()
        ));
    }
}
