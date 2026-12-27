<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSettingsInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PeriodInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceOrderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * Creates sliders
 */
interface SliderFactoryInterface
{
    /**
     * Create a slider; every argument is what the method of its name in `SliderInterface` gives
     *
     * @param int $id
     * @param int $revision
     * @param string $name
     * @param string $code
     * @param bool $isOn
     * @param PeriodInterface $period
     * @param list<int>|null $storeIds
     * @param list<int>|null $customerGroupIds
     * @param StoreTextInterface $heading
     * @param StoreTextInterface $screenReaderName
     * @param string $sourceCode
     * @param list<KeptSourceInterface> $sources
     * @param string $typeCode
     * @param list<KeptSettingsInterface> $types
     * @param list<OwnFieldInterface> $ownFields
     * @param list<SliderItemInterface> $items
     * @param list<string> $places
     * @param list<PlaceOrderInterface> $placeOrders
     * @param string $cssClass
     * @param string $css
     * @param ChangeInterface|null $lastChange
     * @return SliderInterface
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
    ): SliderInterface;
}
