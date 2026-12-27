<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Config;

use Hryvinskyi\ContentSliderApi\Api\Config\ScreensInterface;

/**
 * Reads where the screens begin
 */
class Screens implements ScreensInterface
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
    public function getTabletStart(int $storeId): int
    {
        return $this->settings->whole(self::XML_PATH_TABLET, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getDesktopStart(int $storeId): int
    {
        return $this->settings->whole(self::XML_PATH_DESKTOP, $storeId);
    }
}
