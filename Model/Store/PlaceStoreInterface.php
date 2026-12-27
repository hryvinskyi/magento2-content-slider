<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;

/**
 * Where the order of the sliders in each place is kept
 */
interface PlaceStoreInterface
{
    /**
     * Get the sliders of a place
     *
     * @param string $place
     * @return list<int>
     */
    public function getOrder(string $place): array;

    /**
     * Get the sliders of a place and let nobody else change them until the transaction ends
     *
     * @param string $place
     * @return list<int>
     */
    public function holdOrder(string $place): array;

    /**
     * Get who changed a place last
     *
     * @param string $place
     * @return ChangeInterface|null null when nobody ever did
     */
    public function getLastChange(string $place): ?ChangeInterface;

    /**
     * Write the sliders of a place
     *
     * @param string $place
     * @param list<int> $sliderIds
     * @param ChangeInterface $change
     * @return void
     */
    public function putOrder(string $place, array $sliderIds, ChangeInterface $change): void;
}
