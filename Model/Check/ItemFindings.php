<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckAction;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;

/**
 * How a warning names an item and leads to it
 */
class ItemFindings
{
    /**
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(private readonly CheckResultFactoryInterface $results)
    {
    }

    /**
     * Get what an item is called in a sentence
     *
     * @param SliderItemInterface $item
     * @param int $number
     * @param int $storeId
     * @return string
     */
    public function getName(SliderItemInterface $item, int $number, int $storeId): string
    {
        $title = trim($item->getTitle()->forStore($storeId));

        return $title !== '' ? $title : (string) __('Item %1', $number);
    }

    /**
     * Warn about an item that a person has to open
     *
     * @param string $code
     * @param string $title
     * @param string $text
     * @param int $number
     * @param string $field
     * @return CheckResultInterface
     */
    public function warn(string $code, string $title, string $text, int $number, string $field): CheckResultInterface
    {
        return $this->warnWith($code, $title, $text, $number, $field, CheckAction::OpenItem, (string) __('Open it'));
    }

    /**
     * Warn about an item that can be put right at once
     *
     * @param string $code
     * @param string $title
     * @param string $text
     * @param int $number
     * @param string $field
     * @param CheckAction $action
     * @param string $label
     * @return CheckResultInterface
     */
    public function warnWith(
        string $code,
        string $title,
        string $text,
        int $number,
        string $field,
        CheckAction $action,
        string $label
    ): CheckResultInterface {
        return $this->results->result(
            $code,
            CheckTone::Warning,
            $title,
            $text,
            $field,
            $number,
            $action,
            $label
        );
    }
}
