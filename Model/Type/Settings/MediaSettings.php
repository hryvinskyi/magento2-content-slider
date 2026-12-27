<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type\Settings;

use Hryvinskyi\ContentSlider\Model\Type\SettingGroup;
use Hryvinskyi\ContentSliderApi\Api\Config\ScreensInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * Settings about pictures and the screens they are cut for
 */
class MediaSettings
{
    private const RATIOS = ['21:9', '16:9', '3:2', '4:3', '1:1', '4:5', '3:4', '9:16'];

    /**
     * @param SettingFactoryInterface $settings
     * @param ScreensInterface $screens
     */
    public function __construct(
        private readonly SettingFactoryInterface $settings,
        private readonly ScreensInterface $screens
    ) {
    }

    /**
     * Describe the shape of the picture on each screen
     *
     * @param string $desktop
     * @param string $tablet
     * @param string $phone
     * @return SettingInterface
     */
    public function ratio(string $desktop, string $tablet, string $phone): SettingInterface
    {
        return $this->settings->setting(
            SettingCodeInterface::RATIO,
            SettingKindInterface::SCREEN_CHOICE,
            (string) __('Shape of the picture'),
            [
                Screen::Desktop->value => $desktop,
                Screen::Tablet->value => $tablet,
                Screen::Phone->value => $phone,
            ],
            array_map(fn (string $ratio) => $this->settings->option($ratio, $ratio), self::RATIOS),
            help: (string) __(
                'Pictures are cut to it around their focus point, once, when they are saved. The page asks for the'
                . ' size it shows.'
            ),
            group: SettingGroup::Media->value
        );
    }

    /**
     * Describe the shade that makes a text over a picture easier to read
     *
     * @param Shade $default
     * @return list<SettingInterface>
     */
    public function shade(Shade $default): array
    {
        return [
            $this->settings->setting(
                SettingCodeInterface::SHADE,
                SettingKindInterface::SEGMENTED,
                (string) __('Shade over the picture'),
                $default->value,
                [
                    $this->settings->option(Shade::None->value, (string) __('None')),
                    $this->settings->option(Shade::Gradient->value, (string) __('Under the text')),
                    $this->settings->option(Shade::Full->value, (string) __('All of it')),
                ],
                group: SettingGroup::Media->value
            ),
            $this->settings->setting(
                SettingCodeInterface::SHADE_STRENGTH,
                SettingKindInterface::RANGE,
                (string) __('Strength'),
                35,
                limits: $this->settings->limits(0, 80, 5),
                suffix: '%',
                group: SettingGroup::Media->value,
                shownWhen: [$this->settings->condition(
                    SettingCodeInterface::SHADE,
                    [Shade::Gradient->value, Shade::Full->value]
                )]
            ),
        ];
    }

    /**
     * Describe where the screens begin
     *
     * @param int $storeId
     * @return list<SettingInterface>
     */
    public function screens(int $storeId): array
    {
        return [
            $this->settings->setting(
                SettingCodeInterface::SCREENS,
                SettingKindInterface::SELECT,
                (string) __('Screens'),
                'shop',
                [
                    $this->settings->option('shop', (string) __('The shop’s: phone, tablet, desktop')),
                    $this->settings->option('own', (string) __('This slider’s own')),
                ],
                help: (string) __('The shop’s screens are set once, in Settings.'),
                group: SettingGroup::Media->value
            ),
            $this->start(
                SettingCodeInterface::TABLET_FROM,
                (string) __('Tablet starts at'),
                $this->screens->getTabletStart($storeId)
            ),
            $this->start(
                SettingCodeInterface::DESKTOP_FROM,
                (string) __('Desktop starts at'),
                $this->screens->getDesktopStart($storeId),
                (string) __('Pictures of this slider are cut for these screens as well.')
            ),
        ];
    }

    /**
     * Describe the width from which one screen begins
     *
     * @param string $code
     * @param string $label
     * @param int $default
     * @param string $help
     * @return SettingInterface
     */
    private function start(string $code, string $label, int $default, string $help = ''): SettingInterface
    {
        return $this->settings->setting(
            $code,
            SettingKindInterface::NUMBER,
            $label,
            $default,
            limits: $this->settings->limits(320, 4000, 1),
            help: $help,
            suffix: 'px',
            group: SettingGroup::Media->value,
            shownWhen: [$this->settings->condition(SettingCodeInterface::SCREENS, ['own'])]
        );
    }
}
