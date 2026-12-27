<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Usage;

use Hryvinskyi\ContentSlider\Model\Usage\SliderCodeFinder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which sliders the text of a page or a block names
 */
class SliderCodeFinderTest extends TestCase
{
    /**
     * @param string $text
     * @param list<string> $codes
     * @return void
     */
    #[DataProvider('texts')]
    public function testASliderIsFoundInEveryFormAnEditorWritesIt(string $text, array $codes): void
    {
        self::assertSame($codes, (new SliderCodeFinder())->find($text));
    }

    /**
     * @return array<string,array{string, list<string>}>
     */
    public static function texts(): array
    {
        return [
            'the line of code, twice, and another one' => [
                '<p>{{content_slider id="home-hero"}} {{content_slider id="home-hero"}}</p>{{content_slider id="b"}}',
                ['home-hero', 'b'],
            ],
            'single quotes' => ["{{content_slider id='home-hero'}}", ['home-hero']],
            'no quotes' => ['{{content_slider id=home-hero}}', ['home-hero']],
            'a widget of any type that is given a slider' => [
                '{{widget type="Vendor\Module\Block\Slider" content_slider="home-hero" template="a.phtml"}}',
                ['home-hero'],
            ],
            'quotes escaped by the page editor' => [
                '{{widget type=&quot;Vendor\Module\Block\Slider&quot; content_slider=&quot;home-hero&quot;}}',
                ['home-hero'],
            ],
            'what names something else' => [
                '{{block id="home-hero"}} {{widget type="A" id="home-hero"}} content_slider id="home-hero"'
                    . ' {{content_slider block_id="home-hero"}}',
                [],
            ],
        ];
    }
}
