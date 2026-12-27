<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\FolderUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PictureUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;

/**
 * Creates the answers to who uses a file or a folder
 */
interface UseFactoryInterface
{
    /**
     * Create the use of a file
     *
     * @param SliderInterface $slider
     * @param int $itemNumber
     * @param string $path
     * @return PictureUseInterface
     */
    public function picture(SliderInterface $slider, int $itemNumber, string $path): PictureUseInterface;

    /**
     * Create the use of a folder
     *
     * @param SliderInterface $slider
     * @param string $folder
     * @param bool $isChosen
     * @return FolderUseInterface
     */
    public function folder(SliderInterface $slider, string $folder, bool $isChosen): FolderUseInterface;
}
