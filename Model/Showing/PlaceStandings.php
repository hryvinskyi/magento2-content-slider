<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\PlaceStandingsInterface;

/**
 * Tells how the sliders of a place stand
 */
class PlaceStandings implements PlaceStandingsInterface
{
    private const DEFAULT_SCOPE = 0;

    /**
     * @param PlaceSliders $sliders
     * @param Standings $standings
     * @param StoreDays $days
     */
    public function __construct(
        private readonly PlaceSliders $sliders,
        private readonly Standings $standings,
        private readonly StoreDays $days
    ) {
    }

    /**
     * @inheritDoc
     */
    public function forVisitor(string $place, int $storeId, int $customerGroupId, ?string $day = null): array
    {
        return $this->standings->forVisitor(
            $this->sliders->of($place),
            $storeId,
            $customerGroupId,
            $day ?? $this->days->today($storeId)
        );
    }

    /**
     * @inheritDoc
     */
    public function forEverybody(string $place, ?string $day = null): array
    {
        return $this->standings->forEverybody(
            $this->sliders->of($place),
            $day ?? $this->days->today(self::DEFAULT_SCOPE)
        );
    }
}
