<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type;

use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\ContentSliderApi\Api\DisplayTypeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\Screen;

/**
 * What the types of the module have in common: four tabs, three screens, and the needs of their movement
 */
abstract class AbstractType implements DisplayTypeInterface
{
    /**
     * @inheritDoc
     */
    public function getIcon(): string
    {
        return $this->getCode();
    }

    /**
     * @inheritDoc
     */
    public function getTabs(): array
    {
        return [
            SettingGroup::Own->value => $this->getTabLabel(),
            SettingGroup::Media->value => (string) __('Media'),
            SettingGroup::Content->value => (string) __('Content'),
            SettingGroup::General->value => (string) __('General'),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getEngineNeeds(): array
    {
        return Settings\MovementSettings::ENGINE_NEEDS;
    }

    /**
     * @inheritDoc
     */
    public function getScreens(): array
    {
        return Screen::cases();
    }

    /**
     * Get the name of the first tab, translated
     *
     * @return string
     */
    protected function getTabLabel(): string
    {
        return $this->getLabel();
    }
}
