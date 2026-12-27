<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\PictureUseInterface;

/**
 * A file, and the item that names it
 */
class PictureUse implements PictureUseInterface
{
    /**
     * @param int $sliderId
     * @param string $sliderName
     * @param int $itemNumber
     * @param string $path
     */
    public function __construct(
        private readonly int $sliderId,
        private readonly string $sliderName,
        private readonly int $itemNumber,
        private readonly string $path
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getSliderId(): int
    {
        return $this->sliderId;
    }

    /**
     * @inheritDoc
     */
    public function getSliderName(): string
    {
        return $this->sliderName;
    }

    /**
     * @inheritDoc
     */
    public function getItemNumber(): int
    {
        return $this->itemNumber;
    }

    /**
     * @inheritDoc
     */
    public function getPath(): string
    {
        return $this->path;
    }
}
