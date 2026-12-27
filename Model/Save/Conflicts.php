<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

use Hryvinskyi\ContentSlider\Model\Place\PlaceNames;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderChangedException;

/**
 * Refuses a save that would undo a change, and says whose it was
 */
class Conflicts
{
    /**
     * @param MomentWordsInterface $moments
     * @param PlaceNames $places
     */
    public function __construct(
        private readonly MomentWordsInterface $moments,
        private readonly PlaceNames $places
    ) {
    }

    /**
     * Refuse to save a slider that was changed meanwhile
     *
     * @param ChangeInterface $change
     * @return never
     * @throws SliderChangedException
     */
    public function ofSlider(ChangeInterface $change): never
    {
        throw new SliderChangedException(
            __(
                'Not saved: %1 changed this slider at %2. Open it again to see it; your changes would be lost.',
                $change->getPerson(),
                $this->moments->of($change->getMoment())
            ),
            $change
        );
    }

    /**
     * Refuse to save an order that was changed meanwhile
     *
     * @param ChangeInterface $change
     * @param string $place
     * @return never
     * @throws SliderChangedException
     */
    public function ofPlace(ChangeInterface $change, string $place): never
    {
        throw new SliderChangedException(
            __(
                'Not saved: %1 changed the order at %2. Open it again to see it; your changes would be lost.',
                $change->getPerson(),
                $this->places->of($place)
            ),
            $change,
            $place
        );
    }
}
