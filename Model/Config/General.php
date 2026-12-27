<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Config;

use Hryvinskyi\ContentSliderApi\Api\Config\GeneralInterface;

/**
 * Reads whether sliders are shown
 */
class General implements GeneralInterface
{
    /**
     * @param ShopSettings $settings
     */
    public function __construct(private readonly ShopSettings $settings)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->settings->flag(self::XML_PATH_ENABLED, $storeId);
    }
}
