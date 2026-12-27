<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Outside;

use Hryvinskyi\ContentSlider\Model\Address\SeenAddress;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;

/**
 * The web addresses the items of sliders lead to
 */
class SliderAddresses
{
    use SeenAddress;

    /**
     * @param SliderListInterface $sliders
     */
    public function __construct(private readonly SliderListInterface $sliders)
    {
    }

    /**
     * Get them, of the sliders that show items of their own
     *
     * @return list<string> each once, as a page prints it
     */
    public function getAll(): array
    {
        $addresses = [];
        foreach ($this->sliders->getAll() as $slider) {
            foreach ($slider->getSourceCode() === SliderInterface::SOURCE_CUSTOM ? $slider->getItems() : [] as $item) {
                $link = $item->getLink();
                $address = $link?->getKind() === ItemLinkInterface::KIND_ADDRESS && !$link->isEmpty()
                    ? $this->toSeen($link->getTarget())
                    : '';
                if (preg_match('~^https?://~i', $address) === 1) {
                    $addresses[] = $address;
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
