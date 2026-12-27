<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Rule;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRuleInterface;
use Hryvinskyi\ContentSliderApi\Api\TypeSettingsInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;

/**
 * The chosen type takes the settings it is given, and its own screens begin in order
 *
 * What is kept for other types is not looked at: it does nothing until somebody chooses them.
 */
class TypeSettingsRule implements SliderRuleInterface
{
    /**
     * @param ProblemFactoryInterface $problems
     * @param DisplayTypePoolInterface $types
     * @param TypeSettingsInterface $settings
     */
    public function __construct(
        private readonly ProblemFactoryInterface $problems,
        private readonly DisplayTypePoolInterface $types,
        private readonly TypeSettingsInterface $settings
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(SliderInterface $slider, ?SliderInterface $stored): array
    {
        $type = $slider->getTypeCode();
        if (!$this->types->has($type)) {
            return [];
        }

        $values = $this->settings->read($slider, 0);
        $problems = [];
        foreach ($values->getRefusals() as $refusal) {
            $problems[] = $this->problems->problem(
                'type_setting',
                sprintf('types.%s.%s', $type, $refusal->getCode()),
                $refusal->getSentence()
            );
        }
        $screens = $this->checkScreens($type, $values);

        return $screens === null ? $problems : [...$problems, $screens];
    }

    /**
     * Check that a desktop is wider than a tablet
     *
     * @param string $type
     * @param SettingValuesInterface $values
     * @return ProblemInterface|null
     */
    private function checkScreens(string $type, SettingValuesInterface $values): ?ProblemInterface
    {
        $desktop = SettingCodeInterface::DESKTOP_FROM;
        if (!array_key_exists($desktop, $values->getAll()) || !$values->isOffered($desktop)) {
            return null;
        }
        $tablet = $values->getWhole(SettingCodeInterface::TABLET_FROM);

        return $values->getWhole($desktop) > $tablet ? null : $this->problems->problem(
            'screens_order',
            sprintf('types.%s.%s', $type, $desktop),
            (string) __('Desktop has to start after tablet, which starts at %1.', $tablet)
        );
    }
}
