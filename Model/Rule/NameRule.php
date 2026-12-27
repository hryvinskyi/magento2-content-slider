<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule;

use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderCodesInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;

/**
 * A slider has a name, and a new one a name that makes a code nobody has
 */
class NameRule implements SliderRuleInterface
{
    private const LONGEST = 255;

    /**
     * @param ProblemFactoryInterface $problems
     * @param SliderCodesInterface $codes
     */
    public function __construct(
        private readonly ProblemFactoryInterface $problems,
        private readonly SliderCodesInterface $codes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        if (trim($slider->getName()) === '') {
            return [$this->problems->problem('name_missing', 'name', (string) __('Give it a name.'))];
        }
        if (mb_strlen($slider->getName()) > self::LONGEST) {
            return [$this->problems->problem(
                'name_too_long',
                'name',
                (string) __('This name is too long. The most is %1 characters.', self::LONGEST)
            )];
        }
        if ($stored !== null) {
            return [];
        }
        if ($slider->getCode() === '') {
            return [$this->problems->problem(
                'name_without_letters',
                'name',
                (string) __('Use a letter or a digit in the name: its code is made of them.')
            )];
        }

        return $this->codes->isFree($slider->getCode()) ? [] : [$this->problems->problem(
            'name_taken',
            'name',
            (string) __('There is a slider with this name. Its code would be the same.')
        )];
    }
}
