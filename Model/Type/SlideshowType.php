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
 * One item at a time, with its text over the picture
 */
class SlideshowType extends AbstractType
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
        return 'slideshow';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Slideshow');
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return (string) __('One item at a time, over its picture. For the top of a page.');
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 10;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(int $storeId): array
    {
        return [
            $this->movement->arrows('inside'),
            $this->movement->arrowsOnHover(false),
            $this->movement->navigation([
                'dots' => (string) __('Dots'),
                'thumbs' => (string) __('Pictures'),
                'count' => (string) __('1 / 5'),
                'none' => (string) __('None'),
            ], 'dots', $storeId),
            $this->movement->effect(),
            $this->settings->setting(
                SettingCodeInterface::SLOW_ZOOM,
                SettingKindInterface::SWITCH,
                (string) __('Slow zoom while it stands'),
                false,
                group: SettingGroup::Own->value
            ),
            $this->movement->loop(),
            ...$this->movement->autoplay(),
            $this->media->ratio('21:9', '16:9', '4:5'),
            ...$this->media->shade(Shade::Gradient),
            ...$this->media->screens($storeId),
            ...$this->content->overPicture(),
            ...$this->content->parts('large', true),
            ...$this->general->all('full', $storeId),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLayout(): ItemLayout
    {
        return ItemLayout::One;
    }
}
