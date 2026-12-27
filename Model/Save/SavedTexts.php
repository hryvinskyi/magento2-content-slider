<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Save;

use Hryvinskyi\ContentSlider\Model\Text\MarkupRightInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\TextCleanerInterface;

/**
 * Cleans the texts of a slider on its way to the shop
 *
 * What nobody may write goes out of every text. A person who may not write HTML loses all of it, but only in what the
 * shop does not have yet: whoever changes a day does not take the markup out of the words of others.
 */
class SavedTexts
{
    /**
     * @param TextCleanerInterface $cleaner
     * @param MarkupRightInterface $right
     */
    public function __construct(
        private readonly TextCleanerInterface $cleaner,
        private readonly MarkupRightInterface $right
    ) {
    }

    /**
     * Get the slider with clean texts
     *
     * @param SliderInterface $slider
     * @param SliderInterface|null $stored
     * @return SliderInterface
     */
    public function clean(SliderInterface $slider, ?SliderInterface $stored): SliderInterface
    {
        $known = $stored?->getMarkupTexts() ?? [];
        $mayWriteMarkup = $this->right->isGiven();

        return $slider->withMarkupTexts(
            fn (string $text): string => $mayWriteMarkup || in_array($text, $known, true)
                ? $this->cleaner->clean($text)
                : $this->cleaner->withoutMarkup($text)
        );
    }
}
