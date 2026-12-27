<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * Items that come on a later day are not in the preview, and the person is told so
 */
class WaitingItemCheck implements CheckInterface
{
    /**
     * @param DayWordsInterface $days
     * @param ItemFindings $items
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(
        private readonly DayWordsInterface $days,
        private readonly ItemFindings $items,
        private readonly CheckResultFactoryInterface $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        $waiting = [];
        foreach ($subject->getOwnItems() as $number => $item) {
            $from = $item->getPeriod()->getFrom();
            if ($item->isShown() && $from !== null && $from > $subject->getDay()) {
                $waiting[$number] = $from;
            }
        }
        if ($waiting === []) {
            return [];
        }

        asort($waiting);
        $next = array_key_first($waiting);
        $name = $this->items->getName($subject->getOwnItems()[$next], $next, $subject->getStoreId());
        $day = $this->days->of($waiting[$next]);
        $isOne = count($waiting) === 1;

        return [$this->results->result(
            'waiting',
            CheckTone::Fine,
            $isOne
                ? (string) __('One item waits for its day')
                : (string) __('%1 items wait for their day', count($waiting)),
            $isOne
                ? (string) __('“%1” comes on %2. Change the date above the preview to see it.', $name, $day)
                : (string) __(
                    '“%1” comes first, on %2. Change the date above the preview to see it.',
                    $name,
                    $day
                ),
            'from',
            $next
        )];
    }
}
