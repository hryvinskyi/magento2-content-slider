<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * What a person asks about items that have a price: whether there are any, whose price is shown, and what it costs
 */
class PricedItemsCheck implements CheckInterface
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
        if (!$this->hasField($subject, SourceFieldInterface::PRICE)) {
            return [];
        }
        $results = [
            $this->results->result(
                'prices',
                CheckTone::Fine,
                (string) __('Prices are right for everybody'),
                (string) __(
                    'They come from the theme’s price block, by customer group and store view, not from the slider.'
                )
            ),
            $this->results->result(
                'one_query',
                CheckTone::Fine,
                (string) __('Loads one query for all items'),
                (string) __('And is written again when one of these products changes.')
            ),
        ];

        return $subject->getFoundItems() === [] ? [$this->warnOfNone(), ...$results] : $results;
    }

    /**
     * Warn that nothing was found
     *
     * @return CheckResultInterface
     */
    private function warnOfNone(): CheckResultInterface
    {
        return $this->results->result(
            'nothing_found',
            CheckTone::Warning,
            (string) __('No product fits'),
            (string) __(
                'The place stays empty until one does. Put a second slider in the same place to fill it.'
            )
        );
    }
}
