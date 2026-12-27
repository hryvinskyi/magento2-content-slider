<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule;

use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingReaderInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingRefusalInterface;

/**
 * The chosen source takes the settings the slider has for it
 *
 * A source that is not installed cannot say so, and what is only kept for another one is not looked at.
 */
class SourceSettingsRule implements SliderRuleInterface
{
    /**
     * @param ProblemFactoryInterface $problems
     * @param SourcePoolInterface $sources
     * @param SettingReaderInterface $settings
     */
    public function __construct(
        private readonly ProblemFactoryInterface $problems,
        private readonly SourcePoolInterface $sources,
        private readonly SettingReaderInterface $settings
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        $code = $slider->getSourceCode();
        if (!$this->sources->has($code)) {
            return [];
        }
        $values = $this->settings->read(
            $this->sources->get($code)->getSettings(),
            $slider->getSource($code)?->getValues() ?? []
        );

        return array_map(fn (SettingRefusalInterface $refusal): ProblemInterface => $this->problems->problem(
            'source_setting',
            sprintf('sources.%s.%s', $code, $refusal->getCode()),
            $refusal->getSentence()
        ), $values->getRefusals());
    }
}
