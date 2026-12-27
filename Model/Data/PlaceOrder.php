<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;

/**
 * The order a person saw and the one that is wanted
 */
class PlaceOrder implements PlaceOrderInterface
{
    /**
     * @param string $place
     * @param list<int> $seen
     * @param list<int> $wanted
     */
    public function __construct(
        private readonly string $place,
        private readonly array $seen,
        private readonly array $wanted
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getPlace(): string
    {
        return $this->place;
    }

    /**
     * @inheritDoc
     */
    public function getSeen(): array
    {
        return $this->seen;
    }

    /**
     * @inheritDoc
     */
    public function getWanted(): array
    {
        return $this->wanted;
    }
}
