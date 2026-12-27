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
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;

/**
 * The classes are names with spaces between them
 */
class CssClassRule implements SliderRuleInterface
{
    private const CLASSES = '~^[A-Za-z0-9_ -]*$~D';

    /**
     * @param ProblemFactoryInterface $problems
     */
    public function __construct(private readonly ProblemFactoryInterface $problems)
    {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        return preg_match(self::CLASSES, $slider->getCssClass()) === 1 ? [] : [$this->problems->problem(
            'css_class',
            'css_class',
            (string) __('A class holds only letters, digits, “-” and “_”. Put a space between two of them.')
        )];
    }
}
