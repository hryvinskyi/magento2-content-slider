<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;

/**
 * Where sliders are kept; it keeps what it is given and asks no rule
 */
interface SliderStoreInterface
{
    /**
     * Find a slider
     *
     * @param int $sliderId
     * @return SliderInterface|null
     */
    public function find(int $sliderId): ?SliderInterface;

    /**
     * Find a slider by its code
     *
     * @param string $code
     * @return SliderInterface|null
     */
    public function findByCode(string $code): ?SliderInterface;

    /**
     * Find several sliders at once
     *
     * @param list<int> $sliderIds
     * @return list<SliderInterface> in the order of the ids, without those that are not there
     */
    public function findMany(array $sliderIds): array;

    /**
     * Get every slider by its name
     *
     * @return list<SliderInterface>
     */
    public function getAll(): array;

    /**
     * Find a slider and let nobody else change it until the transaction ends
     *
     * @param int $sliderId
     * @return SliderInterface|null
     */
    public function hold(int $sliderId): ?SliderInterface;

    /**
     * Whether a slider has a code
     *
     * @param string $code
     * @return bool
     */
    public function hasCode(string $code): bool;

    /**
     * Write a slider with its items and texts, and raise its revision; the places are not written
     *
     * @param SliderInterface $slider
     * @param ChangeInterface $change
     * @return int its id
     * @throws CodeTakenException when another slider took the code at the same moment
     */
    public function put(SliderInterface $slider, ChangeInterface $change): int;

    /**
     * Delete a slider with its items and texts
     *
     * @param int $sliderId
     * @return void
     */
    public function remove(int $sliderId): void;
}
