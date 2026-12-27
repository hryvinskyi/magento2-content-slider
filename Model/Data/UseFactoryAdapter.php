<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\FolderUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\FolderUseInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\PictureUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PictureUseInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;

/**
 * Creates uses through the factories Magento generates
 */
class UseFactoryAdapter implements UseFactoryInterface
{
    /**
     * @param PictureUseInterfaceFactory $pictures
     * @param FolderUseInterfaceFactory $folders
     */
    public function __construct(
        private readonly PictureUseInterfaceFactory $pictures,
        private readonly FolderUseInterfaceFactory $folders
    ) {
    }

    /**
     * @inheritDoc
     */
    public function picture(SliderInterface $slider, int $itemNumber, string $path): PictureUseInterface
    {
        return $this->pictures->create([
            'sliderId' => $slider->getId(),
            'sliderName' => $slider->getName(),
            'itemNumber' => $itemNumber,
            'path' => $path,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function folder(SliderInterface $slider, string $folder, bool $isChosen): FolderUseInterface
    {
        return $this->folders->create([
            'sliderId' => $slider->getId(),
            'sliderName' => $slider->getName(),
            'folder' => $folder,
            'isChosen' => $isChosen,
        ]);
    }
}
