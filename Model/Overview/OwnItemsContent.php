<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Overview;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * Says what the own items of a slider are: all of them, whether visitors see them on the day or not
 */
class OwnItemsContent
{
    private const MOST_PICTURES = 2;

    /**
     * Look at the items of a slider
     *
     * @param SliderInterface $slider
     * @param string $day `Y-m-d`
     * @return array{pictures: list<ItemPictureInterface>, count: int, waiting: list<string>}
     */
    public function of(SliderInterface $slider, string $day): array
    {
        $items = $slider->getItems();
        $pictures = array_filter(array_map(
            static fn (SliderItemInterface $item): ?ItemPictureInterface => $item->getPicture(),
            $items
        ));
        $waiting = [];
        foreach ($items as $item) {
            $from = $item->getPeriod()->getFrom();
            if ($item->isShown() && $from !== null && $from > $day) {
                $waiting[] = $from;
            }
        }
        sort($waiting);

        return [
            'pictures' => array_slice(array_values($pictures), 0, self::MOST_PICTURES),
            'count' => count($items),
            'waiting' => $waiting,
        ];
    }
}
