<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Type\Settings;

use Hryvinskyi\Carousel\Api\EngineInterface;
use Hryvinskyi\Carousel\Api\EngineOptionNoteInterface;
use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentSlider\Model\Engine\AddedFiles;
use Hryvinskyi\ContentSlider\Model\Type\SettingGroup;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingFactoryInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingInterface;
use Hryvinskyi\UiFormElements\Api\Settings\SettingKindInterface;

/**
 * Settings of the slider as a whole, the same with every type
 */
class GeneralSettings
{
    /**
     * @param SettingFactoryInterface $settings
     * @param EnginePoolInterface $engines
     * @param MovementInterface $movement
     * @param AddedFiles $addedFiles
     */
    public function __construct(
        private readonly SettingFactoryInterface $settings,
        private readonly EnginePoolInterface $engines,
        private readonly MovementInterface $movement,
        private readonly AddedFiles $addedFiles
    ) {
    }

    /**
     * Describe all of them
     *
     * @param string $width
     * @param int $storeId
     * @return list<SettingInterface>
     */
    public function all(string $width, int $storeId): array
    {
        return [
            $this->settings->setting(
                SettingCodeInterface::WIDTH,
                SettingKindInterface::SEGMENTED,
                (string) __('Width'),
                $width,
                [
                    $this->settings->option('full', (string) __('Full window')),
                    $this->settings->option('content', (string) __('Page content')),
                ],
                group: SettingGroup::General->value
            ),
            $this->settings->setting(
                'heading',
                SettingKindInterface::TEXT,
                (string) __('Heading above'),
                '',
                placeholder: (string) __('No heading'),
                group: SettingGroup::General->value
            ),
            $this->settings->setting(
                'label',
                SettingKindInterface::TEXT,
                (string) __('Name for screen readers'),
                '',
                help: (string) __('Read out when somebody reaches the slider.'),
                placeholder: (string) __('The heading, or the slider’s name'),
                group: SettingGroup::General->value
            ),
            $this->settings->setting(
                SettingCodeInterface::LOAD_FIRST,
                SettingKindInterface::SELECT,
                (string) __('Load at once'),
                '1',
                [
                    $this->settings->option('1', (string) __('The first item')),
                    $this->settings->option('2', (string) __('The first two items')),
                    $this->settings->option('0', (string) __('Nothing: it is further down the page')),
                ],
                help: (string) __('The rest wait until they are about to come into view.'),
                group: SettingGroup::General->value
            ),
            $this->engine($storeId),
            $this->settings->setting(
                'css_class',
                SettingKindInterface::TEXT,
                (string) __('CSS class'),
                '',
                monospace: true,
                group: SettingGroup::General->value
            ),
            $this->settings->setting(
                'css',
                SettingKindInterface::CSS,
                (string) __('CSS of its own'),
                '',
                help: (string) __('Written for this slider only: a rule here never reaches the rest of the page.'),
                placeholder: '.cs__title { letter-spacing: .02em }',
                monospace: true,
                group: SettingGroup::General->value
            ),
        ];
    }

    /**
     * Describe the choice of what moves the slider
     *
     * @param int $storeId
     * @return SettingInterface
     */
    private function engine(int $storeId): SettingInterface
    {
        $ofTheShop = $this->engines->get($this->movement->getEngine($storeId));
        $options = [$this->settings->option(
            SettingCodeInterface::ENGINE_SHOP,
            (string) __('The shop’s setting: %1', $ofTheShop->getLabel()),
            note: $this->getEngineOptionNote($ofTheShop)
        )];
        foreach ($this->engines->getAll() as $code => $engine) {
            $options[] = $this->settings->option($code, $engine->getLabel(), note: $this->getEngineOptionNote($engine));
        }

        return $this->settings->setting(
            SettingCodeInterface::ENGINE,
            SettingKindInterface::SELECT,
            (string) __('Moved by'),
            SettingCodeInterface::ENGINE_SHOP,
            $options,
            group: SettingGroup::General->value
        );
    }

    /**
     * Get the editor help for an engine that adds files to the page
     *
     * @param EngineInterface $engine
     * @return string '' for one that adds nothing to a page
     */
    private function getEngineOptionNote(EngineInterface $engine): string
    {
        if ($this->addedFiles->of($engine) === []) {
            return '';
        }

        return $engine instanceof EngineOptionNoteInterface ? $engine->getOptionNote() : $engine->getNote();
    }
}
