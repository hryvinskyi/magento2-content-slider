<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

/**
 * Reads the monotonic timer of the system
 */
class SystemStopwatch implements StopwatchInterface
{
    /**
     * @inheritDoc
     */
    public function seconds(): float
    {
        return hrtime(true) / 1e9;
    }
}
