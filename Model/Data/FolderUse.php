<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\FolderUseInterface;

/**
 * A folder, and the slider that takes it
 */
class FolderUse implements FolderUseInterface
{
    /**
     * @param int $sliderId
     * @param string $sliderName
     * @param string $folder
     * @param bool $isChosen
     */
    public function __construct(
        private readonly int $sliderId,
        private readonly string $sliderName,
        private readonly string $folder,
        private readonly bool $isChosen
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
    public function getFolder(): string
    {
        return $this->folder;
    }

    /**
     * @inheritDoc
     */
    public function isChosen(): bool
    {
        return $this->isChosen;
    }
}
