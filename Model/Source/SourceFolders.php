<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Source;

use Hryvinskyi\ContentProvider\Api\SourcePoolInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * Finds the settings of a source that name a folder of the media directory
 *
 * Which of its settings do is what the source says of itself; one that is not installed says nothing.
 */
class SourceFolders
{
    /**
     * @param SourcePoolInterface $sources
     */
    public function __construct(private readonly SourcePoolInterface $sources)
    {
    }

    /**
     * Get the folders a source takes that are a folder or stand inside it
     *
     * @param KeptSourceInterface $source
     * @param string $folder
     * @return array<string,string> the folders by the codes of their settings
     */
    public function getInside(KeptSourceInterface $source, string $folder): array
    {
        if (!$this->sources->has($source->getCode())) {
            return [];
        }
        $values = $source->getValues();
        $folders = [];
        foreach ($this->sources->get($source->getCode())->getSettings() as $setting) {
            $taken = $values[$setting->getCode()] ?? null;
            if ($setting->getKind() === SettingKindInterface::FOLDER
                && is_string($taken)
                && str_starts_with($taken . '/', $folder . '/')
            ) {
                $folders[$setting->getCode()] = $taken;
            }
        }

        return $folders;
    }
}
