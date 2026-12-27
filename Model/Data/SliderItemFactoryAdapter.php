<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemVideoInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * Creates items through the factory Magento generates
 */
class SliderItemFactoryAdapter implements SliderItemFactoryInterface
{
    /**
     * @param SliderItemInterfaceFactory $items
     */
    public function __construct(private readonly SliderItemInterfaceFactory $items)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $id,
        bool $isShown,
        StoreTextInterface $title,
        StoreTextInterface $text,
        StoreTextInterface $badge,
        StoreTextInterface $button,
        ?ItemLinkInterface $link,
        bool $opensNewTab,
        array $tags,
        ?ItemPictureInterface $picture,
        array $morePictures,
        ?ItemVideoInterface $video,
        ItemLookInterface $look,
        PeriodInterface $period,
        array $ownValues
    ): SliderItemInterface {
        return $this->items->create([
            'id' => $id,
            'isShown' => $isShown,
            'title' => $title,
            'text' => $text,
            'badge' => $badge,
            'button' => $button,
            'opensNewTab' => $opensNewTab,
            'tags' => $tags,
            'morePictures' => $morePictures,
            'look' => $look,
            'period' => $period,
            'ownValues' => $ownValues,
            'link' => $link,
            'picture' => $picture,
            'video' => $video,
        ]);
    }
}
