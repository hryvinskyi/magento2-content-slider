<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Measures how long something takes, whatever happens to the clock of the server meanwhile
 */
interface StopwatchInterface
{
    /**
     * Get the seconds since a moment that stays the same
     *
     * @return float
     */
    public function seconds(): float;
}
