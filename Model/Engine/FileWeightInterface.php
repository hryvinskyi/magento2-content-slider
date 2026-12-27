<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Engine;

/**
 * How much files of the theme weigh for a visitor
 */
interface FileWeightInterface
{
    /**
     * Get the weight of files together, compressed as a server sends them
     *
     * @param list<string> $files file ids, such as `Vendor_Module::js/file.js`
     * @return int in bytes; a file that cannot be read weighs nothing
     */
    public function weigh(array $files): int;
}
