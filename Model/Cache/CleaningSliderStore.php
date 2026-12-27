<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderTagsInterface;

/**
 * Keeps sliders and has the pages built again that print one that was written
 *
 * Every write of a slider comes through here, whoever makes it. The places are cleaned too: a page where the slider
 * is not shown yet carries only the tag of the place. A slider that is made may have the code some page already names.
 */
class CleaningSliderStore implements SliderStoreInterface
{
    /**
     * @param SliderStoreInterface $sliders
     * @param SliderTagsInterface $tags
     * @param SavedChanges $changes
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly SliderTagsInterface $tags,
        private readonly SavedChanges $changes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function find(int $sliderId): ?SliderInterface
    {
        return $this->sliders->find($sliderId);
    }

    /**
     * @inheritDoc
     */
    public function findByCode(string $code): ?SliderInterface
    {
        return $this->sliders->findByCode($code);
    }

    /**
     * @inheritDoc
     */
    public function findMany(array $sliderIds): array
    {
        return $this->sliders->findMany($sliderIds);
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return $this->sliders->getAll();
    }

    /**
     * @inheritDoc
     */
    public function hold(int $sliderId): ?SliderInterface
    {
        return $this->sliders->hold($sliderId);
    }

    /**
     * @inheritDoc
     */
    public function hasCode(string $code): bool
    {
        return $this->sliders->hasCode($code);
    }

    /**
     * @inheritDoc
     */
    public function put(SliderInterface $slider, ChangeInterface $change): int
    {
        $id = $this->sliders->put($slider, $change);
        $this->changes->clean([
            $this->tags->ofSlider($id),
            ...array_map($this->tags->ofPlace(...), $slider->getPlaces()),
            ...($slider->getId() === 0 ? [$this->tags->ofMissing()] : []),
        ]);

        return $id;
    }

    /**
     * @inheritDoc
     */
    public function remove(int $sliderId): void
    {
        $this->sliders->remove($sliderId);
        $this->changes->clean([$this->tags->ofSlider($sliderId)]);
    }
}
