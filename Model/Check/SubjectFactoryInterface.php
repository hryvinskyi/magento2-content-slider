<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\Data\MappedItemInterface;
use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;

/**
 * Creates what checks look at
 */
interface SubjectFactoryInterface
{
    /**
     * Create a subject
     *
     * @param SliderInterface $slider
     * @param int $storeId
     * @param string $day `Y-m-d`
     * @param Screen $screen
     * @param DisplayTypeInterface $type
     * @param SettingValuesInterface $settings
     * @param EngineInterface $engine
     * @param SourceInterface|null $source
     * @param ItemListInterface|null $list what the source found
     * @param list<MappedItemInterface> $items those of the list with their fields filled
     * @return CheckSubjectInterface
     */
    public function subject(
        SliderInterface $slider,
        int $storeId,
        string $day,
        Screen $screen,
        DisplayTypeInterface $type,
        SettingValuesInterface $settings,
        EngineInterface $engine,
        ?SourceInterface $source = null,
        ?ItemListInterface $list = null,
        array $items = []
    ): CheckSubjectInterface;
}
