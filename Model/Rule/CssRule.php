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
 * A stylesheet of a slider cannot end the element it is printed in, and loads no other one
 */
class CssRule implements SliderRuleInterface
{
    /**
     * A sign of a stylesheet written by its number, or after a backslash
     */
    private const ESCAPE = '~\\\\(?:([0-9a-f]{1,6})[ \t\r\n\f]?|(.))~isu';
    private const REFUSED = '~(?:<|@import).{0,30}~isu';
    private const LOADED = '~@import.{0,30}~isu';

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
        $css = $slider->getCss();
        $read = (string) preg_replace_callback(
            self::ESCAPE,
            static fn (array $sign): string => $sign[2] ?? (string) mb_chr((int) hexdec($sign[1]), 'UTF-8'),
            $css
        );
        if (preg_match(self::REFUSED, $css, $found) !== 1 && preg_match(self::LOADED, $read, $found) !== 1) {
            return [];
        }

        return [$this->problems->problem(
            'css',
            'css',
            (string) __('This CSS cannot be read near “%1”.', trim($found[0]))
        )];
    }
}
