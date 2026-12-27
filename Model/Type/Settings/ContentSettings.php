<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type\Settings;

use Hryvinskyi\ContentSlider\Model\Type\SettingGroup;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\ContentSliderApi\Api\TypeSettingsInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Position;
use Hryvinskyi\UiFormElements\Api\Settings\SettingConditionInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * Settings about what is written on or beside a picture
 */
class ContentSettings
{
    /**
     * @param SettingFactoryInterface $settings
     */
    public function __construct(private readonly SettingFactoryInterface $settings)
    {
    }

    /**
     * Describe a text that stands over its picture
     *
     * @return list<SettingInterface>
     */
    public function overPicture(): array
    {
        return [
            $this->settings->setting(
                SettingCodeInterface::POSITION,
                SettingKindInterface::POSITION,
                (string) __('Where the text stands'),
                Position::MiddleLeft->value,
                group: SettingGroup::Content->value
            ),
            $this->settings->setting(
                SettingCodeInterface::PHONE_TEXT,
                SettingKindInterface::SEGMENTED,
                (string) __('On a phone'),
                'under',
                [
                    $this->settings->option('under', (string) __('Under the picture')),
                    $this->settings->option('over', (string) __('Over it')),
                ],
                group: SettingGroup::Content->value
            ),
            $this->settings->setting(
                SettingCodeInterface::TEXT_COLOUR,
                SettingKindInterface::SEGMENTED,
                (string) __('Colour of the text'),
                TextColour::Dark->value,
                [
                    $this->settings->option(TextColour::Dark->value, (string) __('Dark')),
                    $this->settings->option(TextColour::Light->value, (string) __('Light')),
                ],
                help: (string) __('An item with a very different picture can have its own.'),
                group: SettingGroup::Content->value
            ),
            $this->settings->setting(
                SettingCodeInterface::TEXT_WIDTH,
                SettingKindInterface::SEGMENTED,
                (string) __('Width of the text'),
                'narrow',
                [
                    $this->settings->option('narrow', (string) __('Narrow')),
                    $this->settings->option('wide', (string) __('Wide')),
                ],
                group: SettingGroup::Content->value
            ),
        ];
    }

    /**
     * Describe who draws an item that has a price
     *
     * @return SettingInterface
     */
    public function card(): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::CARD,
            SettingKindInterface::RADIO,
            (string) __('Draw products with'),
            'own',
            [
                $this->settings->option(
                    'own',
                    (string) __('The slider’s own item'),
                    (string) __('Picture, title, price and badge, set below.')
                ),
                $this->settings->option(
                    'theme',
                    (string) __('The theme’s product card'),
                    (string) __('The same card as in a category, with swatches, stock and Add to Cart.')
                ),
            ],
            group: SettingGroup::Content->value,
            shownWhen: [$this->settings->condition(TypeSettingsInterface::FACT_PRICED, [true])]
        );
    }

    /**
     * Describe whether the text of an item stands under its picture or over it
     *
     * @return SettingInterface
     */
    public function textPlace(): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::TEXT_PLACE,
            SettingKindInterface::SEGMENTED,
            (string) __('The text goes'),
            'under',
            [
                $this->settings->option('under', (string) __('Under the picture')),
                $this->settings->option('over', (string) __('Over it')),
            ],
            group: SettingGroup::Content->value
        );
    }

    /**
     * Describe which parts of an item are shown
     *
     * @param string $titleSize
     * @param bool $hasText whether the text and the button are shown while nobody chose
     * @return list<SettingInterface>
     */
    public function parts(string $titleSize, bool $hasText): array
    {
        return [
            $this->switch(SettingCodeInterface::SHOW_TITLE, (string) __('Title'), true),
            $this->settings->setting(
                SettingCodeInterface::TITLE_SIZE,
                SettingKindInterface::SEGMENTED,
                (string) __('Size'),
                $titleSize,
                [
                    $this->settings->option('small', (string) __('S')),
                    $this->settings->option('medium', (string) __('M')),
                    $this->settings->option('large', (string) __('L')),
                ],
                group: SettingGroup::Content->value,
                shownWhen: [$this->whenOn(SettingCodeInterface::SHOW_TITLE)]
            ),
            $this->switch(SettingCodeInterface::SHOW_TEXT, (string) __('Text'), $hasText),
            $this->switch(SettingCodeInterface::SHOW_BADGE, (string) __('Badge'), true),
            $this->switch(SettingCodeInterface::SHOW_BUTTON, (string) __('Button'), $hasText),
            $this->settings->setting(
                SettingCodeInterface::BUTTON_STYLE,
                SettingKindInterface::SEGMENTED,
                (string) __('Looks like'),
                'filled',
                [
                    $this->settings->option('filled', (string) __('Filled')),
                    $this->settings->option('line', (string) __('Outline')),
                    $this->settings->option('text', (string) __('Link')),
                ],
                group: SettingGroup::Content->value,
                shownWhen: [$this->whenOn(SettingCodeInterface::SHOW_BUTTON)]
            ),
            $this->switch(
                SettingCodeInterface::WHOLE_LINK,
                (string) __('The whole item is a link'),
                true,
                (string) __('Off, only the button is.')
            ),
        ];
    }

    /**
     * Describe a switch
     *
     * @param string $code
     * @param string $label
     * @param bool $default
     * @param string $help
     * @return SettingInterface
     */
    private function switch(string $code, string $label, bool $default, string $help = ''): SettingInterface
    {
        return $this->settings->setting(
            $code,
            SettingKindInterface::SWITCH,
            $label,
            $default,
            help: $help,
            group: SettingGroup::Content->value
        );
    }

    /**
     * Get the condition that a switch is on
     *
     * @param string $code
     * @return SettingConditionInterface
     */
    private function whenOn(string $code): SettingConditionInterface
    {
        return $this->settings->condition($code, [true]);
    }
}
