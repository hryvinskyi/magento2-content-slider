<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the settings of the shop in the forms they have
 *
 * A setting that belongs to a website is read for a store view too: a store view takes the value of its website.
 */
class ShopSettings
{
    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * Read a text
     *
     * @param string $path
     * @param int|null $storeId null for a setting of the whole shop
     * @return string
     */
    public function text(string $path, ?int $storeId = null): string
    {
        $value = $storeId === null
            ? $this->config->getValue($path)
            : $this->config->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Read a yes or a no
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    public function flag(string $path, ?int $storeId = null): bool
    {
        return $this->text($path, $storeId) === '1';
    }

    /**
     * Read a whole number
     *
     * @param string $path
     * @param int|null $storeId
     * @return int
     */
    public function whole(string $path, ?int $storeId = null): int
    {
        return (int) $this->text($path, $storeId);
    }
}
