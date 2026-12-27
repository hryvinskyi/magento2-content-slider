<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Store;

/**
 * Keeps everything a piece of work writes, or nothing of it
 */
interface AllOrNothingInterface
{
    /**
     * Do a piece of work; when it throws, nothing it wrote stays
     *
     * It may stand inside another one, which then decides. When another request took the code of a slider at the same
     * moment, the outermost work is done once more from its beginning: by then the other slider is there to be seen.
     *
     * @template T
     * @param \Closure():T $work
     * @return T
     * @throws CodeTakenException when the code was taken the second time as well
     */
    public function together(\Closure $work): mixed;
}
