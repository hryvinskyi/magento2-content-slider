<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule;

use Hryvinskyi\ContentSlider\Model\Rule\Item\ItemRuleInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;

/**
 * Every item of the slider's own keeps the rules of an item, as long as the slider shows them
 *
 * While the items come from another source nobody sees the slider's own ones, neither on a page nor in the editor, so a
 * half-written one among them does not stop a save. They are asked about when they are chosen again.
 */
class OwnItemsRule implements SliderRuleInterface
{
    /**
     * @param array<string,ItemRuleInterface> $rules
     */
    public function __construct(private readonly array $rules = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        if ($slider->getSourceCode() !== SliderInterface::SOURCE_CUSTOM) {
            return [];
        }
        $problems = [];
        foreach ($slider->getItems() as $position => $item) {
            foreach ($this->rules as $rule) {
                $problems[] = $rule->check($item, $position + 1);
            }
        }

        return array_values(array_filter($problems));
    }
}
