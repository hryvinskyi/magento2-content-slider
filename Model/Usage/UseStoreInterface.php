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
 * Where it is kept which page or block names which sliders
 */
interface UseStoreInterface
{
    /**
     * Keep what a page or block names, instead of what was kept for it before
     *
     * @param PageKind $kind
     * @param int $entityId
     * @param string $title
     * @param list<string> $codes of the sliders; with none nothing is kept
     * @return void
     */
    public function put(PageKind $kind, int $entityId, string $title, array $codes): void;

    /**
     * Forget a page or block
     *
     * @param PageKind $kind
     * @param int $entityId
     * @return void
     */
    public function remove(PageKind $kind, int $entityId): void;

    /**
     * Forget the pages and blocks that the shop does not have any more
     *
     * @return void
     */
    public function forgetGone(): void;
}
