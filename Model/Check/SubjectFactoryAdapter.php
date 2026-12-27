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
use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;

/**
 * Creates subjects with the generated factory
 */
class SubjectFactoryAdapter implements SubjectFactoryInterface
{
    /**
     * @param CheckSubjectInterfaceFactory $subjects
     */
    public function __construct(private readonly CheckSubjectInterfaceFactory $subjects)
    {
    }

    /**
     * @inheritDoc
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
    ): CheckSubjectInterface {
        return $this->subjects->create([
            'slider' => $slider,
            'storeId' => $storeId,
            'day' => $day,
            'screen' => $screen,
            'type' => $type,
            'settings' => $settings,
            'engine' => $engine,
            'source' => $source,
            'list' => $list,
            'items' => $items,
        ]);
    }
}
