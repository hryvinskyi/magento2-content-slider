<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

/**
 * The address a store view's own pages begin with
 */
interface ShopAddressInterface
{
    /**
     * Get it
     *
     * @param int $storeId
     * @return string with a slash at the end
     */
    public function of(int $storeId): string;
}
