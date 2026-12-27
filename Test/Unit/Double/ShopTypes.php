<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;
use Hryvinskyi\ContentSlider\Model\Config\Movement;
use Hryvinskyi\ContentSlider\Model\Config\Screens;
use Hryvinskyi\ContentSlider\Model\Config\ShopSettings;
use Hryvinskyi\ContentSlider\Model\Engine\AddedFiles;
use Hryvinskyi\ContentSlider\Model\Type\DisplayTypePool;
use Hryvinskyi\ContentSlider\Model\Type\GridSliderType;
use Hryvinskyi\ContentSlider\Model\Type\PanelType;
use Hryvinskyi\ContentSlider\Model\Type\Settings\ContentSettings;
use Hryvinskyi\ContentSlider\Model\Type\Settings\GeneralSettings;
use Hryvinskyi\ContentSlider\Model\Type\Settings\MediaSettings;
use Hryvinskyi\ContentSlider\Model\Type\Settings\MovementSettings;
use Hryvinskyi\ContentSlider\Model\Type\SliderType;
use Hryvinskyi\ContentSlider\Model\Type\SlidesetType;
use Hryvinskyi\ContentSlider\Model\Type\SlideshowType;
use Hryvinskyi\ContentSlider\Model\Type\TypeSettings;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopConfig;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\ScreensInterface;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\PlainSettings;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\ShippedReader;

/**
 * The five types put together for a shop whose store view 2 has settings of its own
 */
class ShopTypes
{
    /**
     * @var DisplayTypePool
     */
    public readonly DisplayTypePool $pool;

    /**
     * @var TypeSettings
     */
    public readonly TypeSettings $settings;

    /**
     * @param SourcePoolInterface $sources
     * @param EnginePoolInterface $engines
     */
    public function __construct(
        SourcePoolInterface $sources = new ShopSources(),
        EnginePoolInterface $engines = new ShopEngines()
    ) {
        $shop = new ShopSettings(new ShopConfig([
            MovementInterface::XML_PATH_ENGINE => ['default' => 'builtin', 'store 2' => 'library'],
            ScreensInterface::XML_PATH_TABLET => ['default' => '768', 'store 2' => '700'],
            ScreensInterface::XML_PATH_DESKTOP => ['default' => '1200', 'store 2' => '1100'],
        ]));
        $chosen = new Movement($shop, $engines);
        $plain = PlainSettings::factory();
        $movement = new MovementSettings($plain, $engines, $chosen);
        $media = new MediaSettings($plain, new Screens($shop));
        $content = new ContentSettings($plain);
        $general = new GeneralSettings($plain, $engines, $chosen, new AddedFiles($engines));
        $this->pool = new DisplayTypePool([
            'gridslider' => new GridSliderType($movement, $media, $content, $general),
            'panel' => new PanelType($plain, $movement, $media, $content, $general),
            'slider' => new SliderType($plain, $movement, $media, $content, $general),
            'slideset' => new SlidesetType($plain, $movement, $media, $content, $general),
            'slideshow' => new SlideshowType($plain, $movement, $media, $content, $general),
        ]);
        $this->settings = new TypeSettings(
            $this->pool,
            $sources,
            $engines,
            $chosen,
            $plain,
            ShippedReader::create()
        );
    }
}
