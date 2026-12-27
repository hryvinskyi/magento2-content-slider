<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Source;

use Hryvinskyi\ContentProvider\Api\Data\EntityReferenceInterface;
use Hryvinskyi\ContentProvider\Api\ItemMapperInterface;
use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;
use Hryvinskyi\ContentProvider\Api\SourceQueryFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SourceAnswerInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderSourceInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingReaderInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Asks the source of a slider with the settings and the mapping the slider keeps for it
 */
class SliderSource implements SliderSourceInterface
{
    /**
     * @param SourcePoolInterface $sources
     * @param SettingReaderInterface $settings
     * @param SourceQueryFactoryInterface $queries
     * @param ItemMapperInterface $mapper
     * @param StoreManagerInterface $stores
     * @param SourceAnswerFactoryInterface $answers
     */
    public function __construct(
        private readonly SourcePoolInterface $sources,
        private readonly SettingReaderInterface $settings,
        private readonly SourceQueryFactoryInterface $queries,
        private readonly ItemMapperInterface $mapper,
        private readonly StoreManagerInterface $stores,
        private readonly SourceAnswerFactoryInterface $answers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function ask(
        SliderInterface $slider,
        int $storeId,
        int $customerGroupId,
        string $day,
        ?EntityReferenceInterface $page = null,
        bool $isPreview = false
    ): ?SourceAnswerInterface {
        $code = $slider->getSourceCode();
        if ($code === SliderInterface::SOURCE_CUSTOM || !$this->sources->has($code)) {
            return null;
        }
        $source = $this->sources->get($code);
        $kept = $slider->getSource($code);
        $mapping = $kept?->getMapping() ?? $source->getUsualMapping();
        $found = $source->getItems($this->queries->create(
            $this->settings->read($source->getSettings(), $kept?->getValues() ?? []),
            $storeId,
            (int) $this->stores->getStore($storeId)->getWebsiteId(),
            $customerGroupId,
            $day,
            page: $page,
            preview: $isPreview,
            fields: $isPreview ? [] : $mapping->getSourceFields()
        ));

        return $this->answers->create($this->mapper->map($source, $mapping, $found->getItems()), $found);
    }
}
