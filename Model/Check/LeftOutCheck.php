<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentProvider\Api\Data\LeftOutInterface;
use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * Names the categories that are not shown for having no picture
 */
class LeftOutCheck implements CheckInterface
{
    private const CATEGORY = 'category';
    private const NO_PICTURE = 'no_picture';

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
        $isOfCategories = array_filter(
            $subject->getFoundItems(),
            static fn (MappedItemInterface $item): bool => $item->getReference()?->getType() === self::CATEGORY
        ) !== [];
        if (!$isOfCategories) {
            return [];
        }

        return array_map($this->say(...), array_values(array_filter(
            $subject->getFound()?->getLeftOut() ?? [],
            static fn (LeftOutInterface $left): bool
                => $left->getReason() === self::NO_PICTURE && $left->getCount() > 0
        )));
    }

    /**
     * Say what was left out
     *
     * @param LeftOutInterface $left
     * @return CheckResultInterface
     */
    private function say(LeftOutInterface $left): CheckResultInterface
    {
        return $this->results->result(
            'left_out',
            CheckTone::Fine,
            $left->getCount() === 1
                ? (string) __('One category is left out')
                : (string) __('%1 categories are left out', $left->getCount()),
            $this->getText($left)
        );
    }

    /**
     * Get the sentence with the names, as many as are known
     *
     * @param LeftOutInterface $left
     * @return string
     */
    private function getText(LeftOutInterface $left): string
    {
        $names = $left->getNames();
        $more = $left->getCount() - count($names);
        if ($names === []) {
            return $left->getSentence();
        }
        if ($more > 0) {
            return (string) __('%1 and %2 more have no picture.', implode(', ', $names), $more);
        }
        $last = array_pop($names);

        return $names === []
            ? (string) __('%1 has no picture.', $last)
            : (string) __('%1 and %2 have no picture.', implode(', ', $names), $last);
    }
}
