<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type;

use Hryvinskyi\ContentSlider\Model\Type\Settings\ContentSettings;
use Hryvinskyi\ContentSlider\Model\Type\Settings\GeneralSettings;
use Hryvinskyi\ContentSlider\Model\Type\Settings\MediaSettings;
use Hryvinskyi\ContentSlider\Model\Type\Settings\MovementSettings;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLayout;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * One item at a time, with its text in a panel beside the picture
 */
class PanelType extends AbstractType
{
    /**
     * @param SettingFactoryInterface $settings
     * @param MovementSettings $movement
     * @param MediaSettings $media
     * @param ContentSettings $content
     * @param GeneralSettings $general
     */
    public function __construct(
        private readonly SettingFactoryInterface $settings,
        private readonly MovementSettings $movement,
        private readonly MediaSettings $media,
        private readonly ContentSettings $content,
        private readonly GeneralSettings $general
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'panel';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Slideshow Panel');
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return (string) __('The picture on one side, the text in a panel beside it.');
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 40;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(int $storeId): array
    {
        return [
            $this->settings->setting(
                SettingCodeInterface::SIDE,
                SettingKindInterface::SEGMENTED,
                (string) __('The text goes'),
                'right',
                [
                    $this->settings->option('left', (string) __('Left')),
                    $this->settings->option('right', (string) __('Right')),
                    $this->settings->option('above', (string) __('Above')),
                    $this->settings->option('below', (string) __('Below')),
                ],
                help: (string) __('On a phone it is always below.'),
                group: SettingGroup::Own->value
            ),
            $this->settings->setting(
                SettingCodeInterface::SHARE,
                SettingKindInterface::SEGMENTED,
                (string) __('The picture takes'),
                '60',
                [
                    $this->settings->option('50', (string) __('Half')),
                    $this->settings->option('60', (string) __('60%')),
                    $this->settings->option('70', (string) __('70%')),
                ],
                group: SettingGroup::Own->value,
                shownWhen: [$this->settings->condition(SettingCodeInterface::SIDE, ['left', 'right'])]
            ),
            $this->settings->setting(
                SettingCodeInterface::PANEL,
                SettingKindInterface::SEGMENTED,
                (string) __('Panel'),
                'cream',
                [
                    $this->settings->option('none', (string) __('Plain')),
                    $this->settings->option('cream', (string) __('Tinted')),
                    $this->settings->option('dark', (string) __('Dark')),
                ],
                group: SettingGroup::Own->value
            ),
            $this->movement->arrows('inside'),
            $this->movement->navigation([
                'dots' => (string) __('Dots'),
                'count' => (string) __('1 / 5'),
                'none' => (string) __('None'),
            ], 'dots', $storeId),
            $this->movement->effect(),
            $this->movement->loop(),
            ...$this->movement->autoplay(),
            $this->media->ratio('16:9', '16:9', '4:3'),
            ...$this->media->screens($storeId),
            ...$this->content->parts('medium', true),
            ...$this->general->all('content', $storeId),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLayout(): ItemLayout
    {
        return ItemLayout::One;
    }

    /**
     * @inheritDoc
     */
    protected function getTabLabel(): string
    {
        return (string) __('Panel');
    }
}
