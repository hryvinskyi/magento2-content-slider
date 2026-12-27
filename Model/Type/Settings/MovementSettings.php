<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type\Settings;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentSlider\Model\Type\SettingGroup;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * Settings about how items stand and move, which several types have
 */
class MovementSettings
{
    /**
     * What settings of movement need from an engine
     */
    public const ENGINE_NEEDS = [
        SettingCodeInterface::EFFECT => EngineInterface::FEATURE_FADE,
        SettingCodeInterface::LOOP => EngineInterface::FEATURE_LOOP,
        SettingCodeInterface::AUTOPLAY => EngineInterface::FEATURE_AUTOPLAY,
        SettingCodeInterface::SECONDS => EngineInterface::FEATURE_AUTOPLAY,
        SettingCodeInterface::PAUSE => EngineInterface::FEATURE_AUTOPLAY,
    ];

    /**
     * @param SettingFactoryInterface $settings
     * @param EnginePoolInterface $engines
     * @param MovementInterface $movement
     */
    public function __construct(
        private readonly SettingFactoryInterface $settings,
        private readonly EnginePoolInterface $engines,
        private readonly MovementInterface $movement
    ) {
    }

    /**
     * Describe where the arrows stand
     *
     * @param string $default
     * @return SettingInterface
     */
    public function arrows(string $default): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::ARROWS,
            SettingKindInterface::SEGMENTED,
            (string) __('Arrows'),
            $default,
            [
                $this->settings->option('inside', (string) __('Inside')),
                $this->settings->option('outside', (string) __('Outside')),
                $this->settings->option('none', (string) __('None')),
            ],
            group: SettingGroup::Own->value
        );
    }

    /**
     * Describe whether the arrows wait for the pointer
     *
     * @param bool $default
     * @return SettingInterface
     */
    public function arrowsOnHover(bool $default): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::ARROWS_ON_HOVER,
            SettingKindInterface::SWITCH,
            (string) __('Show the arrows on hover only'),
            $default,
            help: (string) __('They always show on a touch screen and when reached from the keyboard.'),
            group: SettingGroup::Own->value,
            shownWhen: [$this->settings->condition(SettingCodeInterface::ARROWS, ['inside', 'outside'])]
        );
    }

    /**
     * Describe what shows how many items there are and leads to them
     *
     * Small pictures are offered only with an engine that has them.
     *
     * @param array<string,string> $options the names by the values, in the order they stand
     * @param string $default
     * @param int $storeId
     * @return SettingInterface
     */
    public function navigation(array $options, string $default, int $storeId): SettingInterface
    {
        $offered = [];
        foreach ($options as $value => $label) {
            $offered[] = $this->settings->option($value, $label, shownWhen: $value !== 'thumbs' ? [] : [
                $this->settings->condition(
                    SettingCodeInterface::ENGINE,
                    $this->getEnginesWith(EngineInterface::FEATURE_THUMBS, $storeId)
                ),
            ]);
        }

        return $this->settings->setting(
            SettingCodeInterface::NAVIGATION,
            SettingKindInterface::SEGMENTED,
            (string) __('Navigation'),
            $default,
            $offered,
            group: SettingGroup::Own->value
        );
    }

    /**
     * Describe how one item gives way to the next
     *
     * @return SettingInterface
     */
    public function effect(): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::EFFECT,
            SettingKindInterface::SEGMENTED,
            (string) __('Change'),
            'slide',
            [
                $this->settings->option('slide', (string) __('Slide')),
                $this->settings->option('fade', (string) __('Fade')),
            ],
            help: (string) __('Visitors who ask their device for less motion get no movement either way.'),
            group: SettingGroup::Own->value
        );
    }

    /**
     * Describe whether the first item follows the last one
     *
     * @return SettingInterface
     */
    public function loop(): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::LOOP,
            SettingKindInterface::SWITCH,
            (string) __('After the last one, start again'),
            true,
            group: SettingGroup::Own->value
        );
    }

    /**
     * Describe the movement without a visitor, and how it is stopped
     *
     * @return list<SettingInterface>
     */
    public function autoplay(): array
    {
        $whenPlaying = [$this->settings->condition(SettingCodeInterface::AUTOPLAY, [true])];

        return [
            $this->settings->setting(
                SettingCodeInterface::AUTOPLAY,
                SettingKindInterface::SWITCH,
                (string) __('Play by itself'),
                false,
                group: SettingGroup::Own->value
            ),
            $this->settings->setting(
                SettingCodeInterface::SECONDS,
                SettingKindInterface::NUMBER,
                (string) __('Each one stays for'),
                6,
                limits: $this->settings->limits(2, null, 0.5),
                suffix: (string) __('seconds'),
                group: SettingGroup::Own->value,
                shownWhen: $whenPlaying
            ),
            $this->settings->setting(
                SettingCodeInterface::PAUSE,
                SettingKindInterface::FIXED,
                (string) __('Pause button'),
                (string) __('Always shown'),
                help: (string) __(
                    'Anything that moves for more than five seconds needs a way to stop it. It also pauses under the'
                    . ' pointer, while something in it has the focus, and in a background tab.'
                ),
                group: SettingGroup::Own->value,
                shownWhen: $whenPlaying
            ),
        ];
    }

    /**
     * Describe how many items stand beside each other
     *
     * @param string $label
     * @param string $help
     * @param int|float $step 1 where they are equal parts of a whole, which a part of one cannot be
     * @param int|float $desktop
     * @param int|float $tablet
     * @param int|float $phone
     * @return SettingInterface
     */
    public function columns(
        string $label,
        string $help,
        int|float $step,
        int|float $desktop,
        int|float $tablet,
        int|float $phone
    ): SettingInterface {
        return $this->settings->setting(
            SettingCodeInterface::COLUMNS,
            SettingKindInterface::SCREENS,
            $label,
            [
                Screen::Desktop->value => $desktop,
                Screen::Tablet->value => $tablet,
                Screen::Phone->value => $phone,
            ],
            limits: $this->settings->limits(1, 8, $step),
            help: $help,
            group: SettingGroup::Own->value
        );
    }

    /**
     * Describe the space between items
     *
     * @return SettingInterface
     */
    public function gap(): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::GAP,
            SettingKindInterface::SEGMENTED,
            (string) __('Space between'),
            'medium',
            [
                $this->settings->option('none', (string) __('None')),
                $this->settings->option('small', (string) __('S')),
                $this->settings->option('medium', (string) __('M')),
                $this->settings->option('large', (string) __('L')),
            ],
            group: SettingGroup::Own->value
        );
    }

    /**
     * Get the values of the setting `engine` with which a slider has a feature
     *
     * @param string $feature
     * @param int $storeId
     * @return list<string>
     */
    private function getEnginesWith(string $feature, int $storeId): array
    {
        $values = [];
        foreach ($this->engines->getAll() as $code => $engine) {
            if (in_array($feature, $engine->getFeatures(), true)) {
                $values[] = $code;
            }
        }

        return in_array($this->movement->getEngine($storeId), $values, true)
            ? [SettingCodeInterface::ENGINE_SHOP, ...$values]
            : $values;
    }
}
