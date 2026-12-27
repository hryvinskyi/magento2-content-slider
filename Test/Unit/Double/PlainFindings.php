<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentSlider\Model\Check\CheckResult;
use Hryvinskyi\ContentSlider\Model\Check\CheckSubject;
use Hryvinskyi\ContentSlider\Model\Check\SubjectFactoryInterface;
use Hryvinskyi\ContentSlider\Model\Link\LinkedTarget;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckAction;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypeInterface;
use Hryvinskyi\ContentSliderApi\Api\LinkedTargetFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;

/**
 * Creates what checks and links give without the container
 */
class PlainFindings implements CheckResultFactoryInterface, SubjectFactoryInterface, LinkedTargetFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function result(
        string $code,
        CheckTone $tone,
        string $title,
        string $text,
        string $field = '',
        ?int $itemNumber = null,
        ?CheckAction $action = null,
        string $actionLabel = ''
    ): CheckResultInterface {
        return new CheckResult($code, $tone, $title, $text, $field, $actionLabel, $itemNumber, $action);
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
        return new CheckSubject($slider, $storeId, $day, $screen, $type, $settings, $engine, $source, $list, $items);
    }

    /**
     * @inheritDoc
     */
    public function target(
        LinkState $state,
        string $address,
        string $name,
        array $cacheTags = []
    ): LinkedTargetInterface {
        return new LinkedTarget($state, $address, $name, $cacheTags);
    }
}
