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
 * Sets of items that change together, and can be narrowed by a tag
 */
class SlidesetType extends AbstractType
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
        return 'slideset';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Slideset');
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return (string) __('Sets of items that change together; visitors can filter by tag.');
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 30;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(int $storeId): array
    {
        return [
            $this->movement->columns(
                (string) __('Items in view'),
                '',
                1,
                4,
                2,
                2
            ),
            $this->movement->gap(),
            $this->settings->setting(
                SettingCodeInterface::FILTER,
                SettingKindInterface::SWITCH,
                (string) __('Let visitors filter by tag'),
                true,
                help: (string) __('Only tags that some item has are offered.'),
                group: SettingGroup::Own->value
            ),
            $this->movement->effect(),
            $this->movement->arrows('outside'),
            $this->movement->navigation([
                'dots' => (string) __('Dots'),
                'count' => (string) __('1 / 3'),
                'none' => (string) __('None'),
            ], 'dots', $storeId),
            $this->movement->loop(),
            ...$this->movement->autoplay(),
            $this->media->ratio('1:1', '1:1', '1:1'),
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
