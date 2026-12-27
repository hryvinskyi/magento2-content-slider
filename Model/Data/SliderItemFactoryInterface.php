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
use Hryvinskyi\ContentSliderApi\Api\Data\OwnValueInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * Creates items
 */
interface SliderItemFactoryInterface
{
    /**
     * Create an item; every argument is what the method of its name in `SliderItemInterface` gives
     *
     * @param int $id
     * @param bool $isShown
     * @param StoreTextInterface $title
     * @param StoreTextInterface $text
     * @param StoreTextInterface $badge
     * @param StoreTextInterface $button
     * @param ItemLinkInterface|null $link
     * @param bool $opensNewTab
     * @param list<string> $tags
     * @param ItemPictureInterface|null $picture
     * @param list<string> $morePictures
     * @param ItemVideoInterface|null $video
     * @param ItemLookInterface $look
     * @param PeriodInterface $period
     * @param list<OwnValueInterface> $ownValues
     * @return SliderItemInterface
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
    ): SliderItemInterface;
}
