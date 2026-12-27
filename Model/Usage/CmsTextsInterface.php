<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;

/**
 * Reads the texts of the CMS in which a slider can be named
 */
interface CmsTextsInterface
{
    /**
     * Get every page and every block, a part at a time
     *
     * @return iterable<array{kind: PageKind, id: int, title: string, text: string}>
     */
    public function getAll(): iterable;
}
