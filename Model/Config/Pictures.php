<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Config;

use Hryvinskyi\ContentSliderApi\Api\Config\PicturesInterface;

/**
 * Reads how pictures are cut and written
 */
class Pictures implements PicturesInterface
{
    /**
     * Where the quality of each format of a choice is set
     */
    private const FORMATS = [
        self::FORMATS_AVIF => ['avif' => self::XML_PATH_AVIF_QUALITY, 'webp' => self::XML_PATH_WEBP_QUALITY],
        self::FORMATS_WEBP => ['webp' => self::XML_PATH_WEBP_QUALITY],
        self::FORMATS_ORIGINAL => [],
    ];

    /**
     * @param ShopSettings $settings
     */
    public function __construct(private readonly ShopSettings $settings)
    {
    }

    /**
     * @inheritDoc
     */
    public function getQualities(): array
    {
        return array_map(
            fn (string $path): int => max(1, min(100, $this->settings->whole($path))),
            self::FORMATS[$this->settings->text(self::XML_PATH_FORMATS)] ?? []
        );
    }

    /**
     * @inheritDoc
     */
    public function areCutInBackground(): bool
    {
        return $this->settings->text(self::XML_PATH_UNSAVED) === self::UNSAVED_BACKGROUND;
    }
}
