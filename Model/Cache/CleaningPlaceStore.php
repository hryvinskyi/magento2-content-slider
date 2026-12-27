<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Store\PlaceStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderTagsInterface;

/**
 * Keeps the orders of places and has the pages of a place built again whose order was written
 *
 * A slider that moves is written into the order of the old place and of the new one, so both are cleaned.
 */
class CleaningPlaceStore implements PlaceStoreInterface
{
    /**
     * @param PlaceStoreInterface $places
     * @param SliderTagsInterface $tags
     * @param SavedChanges $changes
     */
    public function __construct(
        private readonly PlaceStoreInterface $places,
        private readonly SliderTagsInterface $tags,
        private readonly SavedChanges $changes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getOrder(string $place): array
    {
        return $this->places->getOrder($place);
    }

    /**
     * @inheritDoc
     */
    public function holdOrder(string $place): array
    {
        return $this->places->holdOrder($place);
    }

    /**
     * @inheritDoc
     */
    public function getLastChange(string $place): ?ChangeInterface
    {
        return $this->places->getLastChange($place);
    }

    /**
     * @inheritDoc
     */
    public function putOrder(string $place, array $sliderIds, ChangeInterface $change): void
    {
        $this->places->putOrder($place, $sliderIds, $change);
        $this->changes->clean([$this->tags->ofPlace($place)]);
    }
}
