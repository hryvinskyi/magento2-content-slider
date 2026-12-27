<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Text;

/**
 * Whether HTML may be written by who saves now
 *
 * A person who is signed in needs the right to save CMS pages. A program that saves with nobody signed in, such as an
 * import from the console or a scheduled job, has it.
 */
interface MarkupRightInterface
{
    /**
     * Whether it may
     *
     * @return bool
     */
    public function isGiven(): bool;
}
