<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Place;

use Hryvinskyi\ContentSliderApi\Api\PlacePoolInterface;

/**
 * Writes the name of a place as a person reads it
 */
class PlaceNames
{
    /**
     * @param PlacePoolInterface $places
     */
    public function __construct(private readonly PlacePoolInterface $places)
    {
    }

    /**
     * Get the name of a place
     *
     * @param string $code
     * @return string the code itself when nobody offers the place any more
     */
    public function of(string $code): string
    {
        if (!$this->places->has($code)) {
            return $code;
        }
        $place = $this->places->get($code);

        return (string) __('%1 · %2', $place->getPageName(), $place->getPositionName());
    }
}
