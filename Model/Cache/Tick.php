<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSliderApi\Api\TagCleanerInterface;

/**
 * Cleans the tags whose moment has come, once a minute
 *
 * A page that was being built when its moment came may be cached after the first cleaning, with what was right before.
 * So tags are kept for a minute more and cleaned by the next run as well. When a cleaning fails they stay, and the next
 * run cleans them, however late it is.
 */
class Tick
{
    private const KEPT_FOR = 60;

    /**
     * @param ChangeStoreInterface $changes
     * @param TagCleanerInterface $cleaner
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly ChangeStoreInterface $changes,
        private readonly TagCleanerInterface $cleaner,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Clean what is due
     *
     * @return void
     */
    public function run(): void
    {
        $now = $this->clock->now()->getTimestamp();
        $due = $this->changes->due($now);
        if ($due === []) {
            return;
        }
        $this->cleaner->clean($due);
        $this->changes->forget($now - self::KEPT_FOR);
    }
}
