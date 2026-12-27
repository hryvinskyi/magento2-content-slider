<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

/**
 * How a person of the shop reads a moment
 */
interface MomentWordsInterface
{
    /**
     * Get the words, by the clock and in the language of the shop's people
     *
     * @param \DateTimeImmutable $moment
     * @return string
     */
    public function of(\DateTimeImmutable $moment): string;
}
