<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;

/**
 * Every rule of the installed modules, asked in their order
 */
class SliderRules implements SliderRuleInterface
{
    /**
     * @param array<string,SliderRuleInterface> $rules
     */
    public function __construct(private readonly array $rules = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        $problems = array_map(
            static fn (SliderRuleInterface $rule): array => $rule->check($slider, $stored),
            array_values($this->rules)
        );

        return array_merge(...$problems);
    }
}
