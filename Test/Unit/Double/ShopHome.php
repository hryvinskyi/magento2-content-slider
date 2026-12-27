<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Link\ShopAddressInterface;

/**
 * A shop whose store views stand beside each other
 */
class ShopHome implements ShopAddressInterface
{
    /**
     * @inheritDoc
     */
    public function of(int $storeId): string
    {
        return 'https://shop.test/view' . $storeId . '/';
    }
}
