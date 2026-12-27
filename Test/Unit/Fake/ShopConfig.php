<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Magento\Framework\App\Config\ScopeConfigInterface;

/**
 * The settings of a shop, each in the scope it was set in
 */
class ShopConfig implements ScopeConfigInterface
{
    /**
     * @param array<string,array<string,mixed>> $values by the path and by the scope, such as `default` and `store 2`
     */
    public function __construct(private readonly array $values)
    {
    }

    /**
     * @inheritDoc
     */
    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        $scope = is_scalar($scopeCode) ? $scopeType . ' ' . $scopeCode : $scopeType;

        return $this->values[$path][$scope] ?? $this->values[$path][ScopeConfigInterface::SCOPE_TYPE_DEFAULT] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return (bool) $this->getValue($path, $scopeType, $scopeCode);
    }
}
