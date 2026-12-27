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

/**
 * Every picture of the slider's own items is described in words
 */
class PictureTextCheck implements CheckInterface
{
    /**
     * @param ItemFindings $items
     */
    public function __construct(private readonly ItemFindings $items)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        foreach ($subject->getOwnItems() as $number => $item) {
            $picture = $item->getPicture();
            if ($picture !== null && trim($picture->getDescription()) === '') {
                return [$this->items->warn(
                    'picture_text',
                    (string) __('A picture says nothing to a screen reader'),
                    (string) __(
                        '“%1” has no line for what its picture shows.',
                        $this->items->getName($item, $number, $subject->getStoreId())
                    ),
                    $number,
                    'picture.shows'
                )];
            }
        }

        return [];
    }
}
