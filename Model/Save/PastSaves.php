<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ContentSlider\Model\Store\SaveEndStoreInterface;

/**
 * Forgets the ids of saves a day after them, when no page asks for their end any more
 */
class PastSaves
{
    private const KEPT_FOR = 86400;

    /**
     * @param SaveEndStoreInterface $ends
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly SaveEndStoreInterface $ends,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Forget the old ones
     *
     * @return void
     */
    public function run(): void
    {
        $this->ends->forget($this->clock->now()->getTimestamp() - self::KEPT_FOR);
    }
}
