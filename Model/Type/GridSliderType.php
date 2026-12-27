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

/**
 * Every item in a grid, each turning its own pictures
 */
class GridSliderType extends AbstractType
{
    /**
     * @param MovementSettings $movement
     * @param MediaSettings $media
     * @param ContentSettings $content
     * @param GeneralSettings $general
     */
    public function __construct(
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
        return 'gridslider';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Grid Slider');
    }

    /**
     * @inheritDoc
     */
    public function getDescription(): string
    {
        return (string) __('A grid where each item is a small slideshow of its own pictures.');
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return 50;
    }

    /**
     * @inheritDoc
     */
    public function getSettings(int $storeId): array
    {
        return [
            $this->movement->columns(
                (string) __('Columns'),
                (string) __('Every item is in view; each one turns its own pictures.'),
                1,
                3,
                2,
                1
            ),
            $this->movement->gap(),
            $this->movement->arrows('inside'),
            $this->movement->arrowsOnHover(true),
            $this->movement->navigation([
                'dots' => (string) __('Dots'),
                'none' => (string) __('None'),
            ], 'dots', $storeId),
            $this->movement->loop(),
            $this->media->ratio('1:1', '1:1', '1:1'),
            ...$this->media->screens($storeId),
            $this->content->card(),
            ...$this->content->parts('small', false),
            ...$this->general->all('content', $storeId),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getLayout(): ItemLayout
    {
        return ItemLayout::Grid;
    }

    /**
     * @inheritDoc
     */
    protected function getTabLabel(): string
    {
        return (string) __('Grid');
    }
}
