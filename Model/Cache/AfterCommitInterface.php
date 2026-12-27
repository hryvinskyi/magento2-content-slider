<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

/**
 * Does work once everybody can read what was written
 */
interface AfterCommitInterface
{
    /**
     * Do a piece of work when the outermost transaction is committed, or at once when there is none
     *
     * A transaction that is rolled back takes the work with it.
     *
     * @param \Closure():void $work
     * @return void
     */
    public function run(\Closure $work): void;
}
