<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Takes the address from the settings of the store view
 */
class ShopAddress implements ShopAddressInterface
{
    /**
     * @param StoreManagerInterface $stores
     */
    public function __construct(private readonly StoreManagerInterface $stores)
    {
    }

    /**
     * @inheritDoc
     */
    public function of(int $storeId): string
    {
        $store = $this->stores->getStore($storeId);

        return $store instanceof Store ? $store->getBaseUrl(UrlInterface::URL_TYPE_LINK) : '/';
    }
}
