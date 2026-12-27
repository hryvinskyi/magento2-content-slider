<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLayout;
use Hryvinskyi\ContentSliderApi\Api\PictureFactsInterface;

/**
 * A picture that is alone in view is wide enough for a full window
 */
class SmallPictureCheck implements CheckInterface
{
    private const FULL_WINDOW = 1920;

    /**
     * @param PictureFactsInterface $pictures
     * @param ItemFindings $items
     */
    public function __construct(
        private readonly PictureFactsInterface $pictures,
        private readonly ItemFindings $items
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        if ($subject->getType()->getLayout() !== ItemLayout::One) {
            return [];
        }
        foreach ($subject->getOwnItems() as $number => $item) {
            $picture = $item->getPicture();
            $width = $picture === null ? null : $this->pictures->getWidth($picture->getPath());
            if ($width !== null && $width < self::FULL_WINDOW) {
                return [$this->items->warn(
                    'small_picture',
                    (string) __(
                        'The picture of “%1” is small',
                        $this->items->getName($item, $number, $subject->getStoreId())
                    ),
                    (string) __(
                        '%1 px wide. Across a full window it needs 1920, twice that on a sharp screen.',
                        $width
                    ),
                    $number,
                    'picture.path'
                )];
            }
        }

        return [];
    }
}
