<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Config;

use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;

/**
 * Reads which engine moves the sliders
 */
class Movement implements MovementInterface
{
    /**
     * The engine that comes with the carousel, so it is always there
     */
    private const BUILT_IN = 'builtin';

    /**
     * @param ShopSettings $settings
     * @param EnginePoolInterface $engines
     */
    public function __construct(
        private readonly ShopSettings $settings,
        private readonly EnginePoolInterface $engines
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getEngine(int $storeId): string
    {
        $chosen = $this->settings->text(self::XML_PATH_ENGINE, $storeId);

        return $this->engines->has($chosen) ? $chosen : self::BUILT_IN;
    }
}
