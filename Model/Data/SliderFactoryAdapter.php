<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * Creates sliders through the factory Magento generates
 */
class SliderFactoryAdapter implements SliderFactoryInterface
{
    /**
     * @param SliderInterfaceFactory $sliders
     */
    public function __construct(private readonly SliderInterfaceFactory $sliders)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $id,
        int $revision,
        string $name,
        string $code,
        bool $isOn,
        PeriodInterface $period,
        ?array $storeIds,
        ?array $customerGroupIds,
        StoreTextInterface $heading,
        StoreTextInterface $screenReaderName,
        string $sourceCode,
        array $sources,
        string $typeCode,
        array $types,
        array $ownFields,
        array $items,
        array $places,
        array $placeOrders,
        string $cssClass,
        string $css,
        ?ChangeInterface $lastChange = null
    ): SliderInterface {
        return $this->sliders->create([
            'id' => $id,
            'revision' => $revision,
            'name' => $name,
            'code' => $code,
            'isOn' => $isOn,
            'period' => $period,
            'heading' => $heading,
            'screenReaderName' => $screenReaderName,
            'sourceCode' => $sourceCode,
            'sources' => $sources,
            'typeCode' => $typeCode,
            'types' => $types,
            'ownFields' => $ownFields,
            'items' => $items,
            'places' => $places,
            'placeOrders' => $placeOrders,
            'cssClass' => $cssClass,
            'css' => $css,
            'storeIds' => $storeIds,
            'customerGroupIds' => $customerGroupIds,
            'lastChange' => $lastChange,
        ]);
    }
}
