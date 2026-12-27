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
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * A row of items that moves along, with several in view
 */
class SliderType extends AbstractType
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
        return 'slider';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Slider');
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return (string) __('A row that scrolls, with several items in view.');
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 20;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(int $storeId): array
    {
        return [
            $this->movement->columns(
                (string) __('Items in view'),
                (string) __('A half shows that there is more to scroll to.'),
                0.5,
                4,
                3,
                1.3
            ),
            $this->movement->gap(),
            $this->settings->setting(
                SettingCodeInterface::STEP,
                SettingKindInterface::SEGMENTED,
                (string) __('An arrow moves by'),
                'one',
                [
                    $this->settings->option('one', (string) __('One item')),
                    $this->settings->option('page', (string) __('A full view')),
                ],
                group: SettingGroup::Own->value
            ),
            $this->movement->arrows('outside'),
            $this->movement->arrowsOnHover(false),
            $this->movement->navigation([
                'bar' => (string) __('Progress bar'),
                'dots' => (string) __('Dots'),
                'none' => (string) __('None'),
            ], 'none', $storeId),
            $this->movement->loop(),
            ...$this->movement->autoplay(),
            $this->media->ratio('4:5', '4:5', '4:5'),
            ...$this->media->shade(Shade::None),
            ...$this->media->screens($storeId),
            $this->content->card(),
            $this->content->textPlace(),
            ...$this->content->parts('small', false),
            ...$this->general->all('content', $storeId),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLayout(): ItemLayout
    {
        return ItemLayout::Row;
    }
}
