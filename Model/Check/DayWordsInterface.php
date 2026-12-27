<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

/**
 * Writes a day for the person who edits
 */
interface DayWordsInterface
{
    /**
     * Get a day in a few signs, without its year
     *
     * @param string $day `Y-m-d`
     * @return string such as `1 Dec`
     */
    public function of(string $day): string;
}
