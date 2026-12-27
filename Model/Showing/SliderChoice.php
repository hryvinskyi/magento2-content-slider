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
use Hryvinskyi\ContentSliderApi\Api\SliderChoiceInterface;

/**
 * Chooses the first slider that fits, and tells how long that holds
 */
class SliderChoice implements SliderChoiceInterface
{
    /**
     * @param PlaceSliders $sliders
     * @param Fit $fit
     * @param NextChange $changes
     * @param StoreDays $days
     * @param ShowingFactoryInterface $answers
     */
    public function __construct(
        private readonly PlaceSliders $sliders,
        private readonly Fit $fit,
        private readonly NextChange $changes,
        private readonly StoreDays $days,
        private readonly ShowingFactoryInterface $answers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forPlace(string $place, int $storeId, int $customerGroupId, ?string $day = null): ChoiceInterface
    {
        return $this->choose($this->sliders->of($place), $storeId, $customerGroupId, $day);
    }

    /**
     * @inheritDoc
     */
    public function forSlider(
        SliderInterface $slider,
        int $storeId,
        int $customerGroupId,
        ?string $day = null
    ): ChoiceInterface {
        return $this->choose([$slider], $storeId, $customerGroupId, $day);
    }

    /**
     * Choose among sliders
     *
     * @param list<SliderInterface> $sliders
     * @param int $storeId
     * @param int $customerGroupId
     * @param string|null $day
     * @return ChoiceInterface
     */
    private function choose(array $sliders, int $storeId, int $customerGroupId, ?string $day): ChoiceInterface
    {
        $shownOn = $day ?? $this->days->today($storeId);

        return $this->answers->choice(
            $shownOn,
            $this->fit->first($sliders, $storeId, $customerGroupId, $shownOn),
            $day === null ? $this->changes->of($sliders, $storeId) : null
        );
    }
}
