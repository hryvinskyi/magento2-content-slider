<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * Pictures that stand for nothing in the shop, as those of a folder, have a title that says what they show
 */
class FilePicturesCheck implements CheckInterface
{
    /**
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(private readonly CheckResultFactoryInterface $results)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        $silent = count(array_filter(
            $subject->getFoundItems(),
            static fn (MappedItemInterface $item): bool => $item->getReference() === null
                && $item->getPicture() !== ''
                && trim($item->getTitle()) === ''
        ));

        return $silent === 0 ? [] : [$this->results->result(
            'file_pictures',
            CheckTone::Warning,
            $silent === 1
                ? (string) __('One picture says nothing to a screen reader')
                : (string) __('%1 pictures say nothing to a screen reader', $silent),
            (string) __(
                'A file has no description. Take the title from the file name, or use Custom items.'
            )
        )];
    }
}
