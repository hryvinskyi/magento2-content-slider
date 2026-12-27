<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Type;

use Hryvinskyi\Carousel\Api\EngineOptionNoteInterface;
use Hryvinskyi\Carousel\Api\EnginePoolInterface;
use Hryvinskyi\ContentSlider\Model\Engine\AddedFiles;
use Hryvinskyi\ContentSlider\Model\Type\Settings\GeneralSettings;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainEngine;
use Hryvinskyi\ContentSliderApi\Api\Config\MovementInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SettingCodeInterface;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\PlainSettings;
use PHPUnit\Framework\TestCase;

/**
 * Where the engine choices get the help shown in the editor
 */
class EngineOptionNoteTest extends TestCase
{
    public function testEngineChoiceUsesItsOwnHelpForTheShopDefaultAndTheExplicitOption(): void
    {
        $library = $this->createStub(EngineOptionNoteInterface::class);
        $library->method('getLabel')->willReturn('Library');
        $library->method('getScripts')->willReturn(['carousel.js', 'library.js']);
        $library->method('getNote')->willReturn('Settings page text.');
        $library->method('getOptionNote')->willReturn('Engine choice text.');

        $engines = $this->createStub(EnginePoolInterface::class);
        $engines->method('get')->willReturnMap([['library', $library]]);
        $engines->method('getAll')->willReturn([
            'builtin' => new PlainEngine('builtin', 'Built-in', [], ['carousel.js']),
            'library' => $library,
        ]);

        $movement = $this->createStub(MovementInterface::class);
        $movement->method('getEngine')->willReturn('library');
        $settings = new GeneralSettings(PlainSettings::factory(), $engines, $movement, new AddedFiles($engines));

        $notes = [];
        foreach ($settings->all('full', 0) as $setting) {
            if ($setting->getCode() !== SettingCodeInterface::ENGINE) {
                continue;
            }
            foreach ($setting->getOptions() as $option) {
                $notes[$option->getValue()] = $option->getNote();
            }
        }

        self::assertSame([
            SettingCodeInterface::ENGINE_SHOP => 'Engine choice text.',
            'builtin' => '',
            'library' => 'Engine choice text.',
        ], $notes);
    }
}
