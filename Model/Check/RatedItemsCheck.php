<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * What is known about people who gave stars
 */
class RatedItemsCheck implements CheckInterface
{
    use FieldKinds;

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
        $hasAuthors = array_filter(
            $subject->getFoundItems(),
            static fn (MappedItemInterface $item): bool => $item->getAuthor() !== ''
        ) !== [];

        return !$hasAuthors || !$this->hasField($subject, SourceFieldInterface::STARS)
            ? []
            : [$this->results->result(
                'authors',
                CheckTone::Fine,
                (string) __('Nothing private is shown'),
                (string) __('Nicknames only, as on the product page.')
            )];
    }
}
