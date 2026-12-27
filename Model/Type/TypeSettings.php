<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\TypeSettingsInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingReaderInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingValuesInterface;

/**
 * Joins the settings of a type with the engine and the source of a slider
 */
class TypeSettings implements TypeSettingsInterface
{
    /**
     * @param DisplayTypePoolInterface $types
     * @param SourcePoolInterface $sources
     * @param EnginePoolInterface $engines
     * @param MovementInterface $movement
     * @param SettingFactoryInterface $settings
     * @param SettingReaderInterface $reader
     */
    public function __construct(
        private readonly DisplayTypePoolInterface $types,
        private readonly SourcePoolInterface $sources,
        private readonly EnginePoolInterface $engines,
        private readonly MovementInterface $movement,
        private readonly SettingFactoryInterface $settings,
        private readonly SettingReaderInterface $reader
    ) {
    }

    /**
     * @inheritDoc
     */
    public function describe(
        string $typeCode,
        int $storeId,
        string $engine = SettingCodeInterface::ENGINE_SHOP
    ): array {
        $type = $this->types->get($typeCode);
        $moving = $this->resolveEngine($engine, $storeId);
        $missing = array_diff($type->getEngineNeeds(), $moving->getFeatures());

        return array_map(
            fn (SettingInterface $setting): SettingInterface => isset($missing[$setting->getCode()])
                ? $this->switchOff($setting, $moving)
                : $setting,
            $type->getSettings($storeId)
        );
    }

    /**
     * @inheritDoc
     */
    public function getFacts(string $sourceCode): array
    {
        $fields = $this->sources->has($sourceCode) ? $this->sources->get($sourceCode)->getFields() : [];

        return [self::FACT_PRICED => in_array(
            SourceFieldInterface::PRICE,
            array_map(static fn (SourceFieldInterface $field): string => $field->getKind(), $fields),
            true
        )];
    }

    /**
     * @inheritDoc
     */
    public function read(SliderInterface $slider, int $storeId): SettingValuesInterface
    {
        $settings = array_filter(
            $this->types->get($slider->getTypeCode())->getSettings($storeId),
            static fn (SettingInterface $setting): bool
                => !in_array($setting->getCode(), SettingCodeInterface::OF_THE_SLIDER, true)
        );
        $given = $slider->getType($slider->getTypeCode())?->getValues() ?? [];
        $engine = $given[SettingCodeInterface::ENGINE] ?? null;
        if (is_string($engine) && !$this->engines->has($engine)) {
            unset($given[SettingCodeInterface::ENGINE]);
        }

        return $this->reader->read(array_values($settings), $given, $this->getFacts($slider->getSourceCode()));
    }

    /**
     * @inheritDoc
     */
    public function getEngine(SliderInterface $slider, int $storeId): EngineInterface
    {
        $this->types->get($slider->getTypeCode());
        $chosen = $slider->getType($slider->getTypeCode())?->getValues()[SettingCodeInterface::ENGINE] ?? null;

        return $this->resolveEngine(is_string($chosen) ? $chosen : SettingCodeInterface::ENGINE_SHOP, $storeId);
    }

    /**
     * Get the engine a value of the setting stands for
     *
     * @param string $chosen
     * @param int $storeId
     * @return EngineInterface that of the shop for one that is not installed
     */
    private function resolveEngine(string $chosen, int $storeId): EngineInterface
    {
        return $this->engines->get($this->engines->has($chosen) ? $chosen : $this->movement->getEngine($storeId));
    }

    /**
     * Get a setting that says why the engine makes it useless
     *
     * @param SettingInterface $setting
     * @param EngineInterface $engine
     * @return SettingInterface
     */
    private function switchOff(SettingInterface $setting, EngineInterface $engine): SettingInterface
    {
        return $this->settings->setting(
            $setting->getCode(),
            $setting->getKind(),
            $setting->getLabel(),
            $setting->getDefault(),
            $setting->getOptions(),
            $setting->getLimits(),
            $setting->getHelp(),
            $setting->getPlaceholder(),
            $setting->getSuffix(),
            $setting->isMonospace(),
            $setting->getGroup(),
            $setting->getConditions(),
            (string) __(
                '%1 does not do this. Choose another engine under Moved by to use it.',
                $engine->getLabel()
            )
        );
    }
}
