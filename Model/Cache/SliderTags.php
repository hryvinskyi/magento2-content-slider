<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Cache;

use Hryvinskyi\ContentSliderApi\Api\SliderTagsInterface;

/**
 * Makes the tags of sliders and places
 *
 * Tags travel in one header with commas between them, so what a place is called keeps only letters, digits and `_`.
 */
class SliderTags implements SliderTagsInterface
{
    private const SLIDER = 'content_slider_';
    private const PLACE = 'content_slider_place_';
    private const SETTINGS = 'content_slider_settings';
    private const MISSING = 'content_slider_missing';

    /**
     * @inheritDoc
     */
    public function ofSlider(int $sliderId): string
    {
        return self::SLIDER . $sliderId;
    }

    /**
     * @inheritDoc
     */
    public function ofPlace(string $place): string
    {
        return self::PLACE . preg_replace('/[^A-Za-z0-9_]/', '_', $place);
    }

    /**
     * @inheritDoc
     */
    public function ofSettings(): string
    {
        return self::SETTINGS;
    }

    /**
     * @inheritDoc
     */
    public function ofMissing(): string
    {
        return self::MISSING;
    }
}
