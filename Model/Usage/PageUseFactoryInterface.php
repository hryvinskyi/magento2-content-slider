<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;

/**
 * Creates the pages and blocks that name a slider
 */
interface PageUseFactoryInterface
{
    /**
     * Create a page or a block
     *
     * @param PageKind $kind
     * @param int $entityId
     * @param string $title
     * @return PageUseInterface
     */
    public function create(PageKind $kind, int $entityId, string $title): PageUseInterface;
}
