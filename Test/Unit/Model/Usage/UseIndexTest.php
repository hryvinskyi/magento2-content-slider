<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Usage;

use Hryvinskyi\ContentSlider\Model\Usage\SliderCodeFinder;
use Hryvinskyi\ContentSlider\Model\Usage\UseIndex;
use Hryvinskyi\ContentSlider\Test\Unit\Double\TextsOfTheShop;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use PHPUnit\Framework\TestCase;

/**
 * What is kept of the texts that name sliders
 */
class UseIndexTest extends TestCase
{
    public function testATextIsKeptWithTheSlidersItNamesNowAndNotWithThoseItNamedBefore(): void
    {
        $shop = new TextsOfTheShop();
        $index = new UseIndex(new SliderCodeFinder(), $shop, $shop);

        $index->follow(PageKind::Page, 7, 'Autumn', '{{content_slider id="hero"}} {{content_slider id="bags"}}');
        $index->follow(PageKind::Block, 7, 'Gifts', '{{content_slider id="hero"}}');
        $index->follow(PageKind::Page, 7, 'Winter', '{{content_slider id="bags"}}');

        self::assertSame(['page 7' => ['Winter', ['bags']], 'block 7' => ['Gifts', ['hero']]], $shop->kept);
    }

    public function testTheNightReadsEveryTextAgainAndForgetsTheOnesThatAreGone(): void
    {
        $shop = new TextsOfTheShop();
        $shop->kept = ['page 1' => ['Old', ['hero']], 'page 2' => ['Gone', ['hero']]];
        $shop->texts = [
            ['kind' => PageKind::Page, 'id' => 1, 'title' => 'New', 'text' => '<p>No slider any more</p>'],
            ['kind' => PageKind::Block, 'id' => 3, 'title' => 'Gifts', 'text' => '{{content_slider id="hero"}}'],
        ];

        (new UseIndex(new SliderCodeFinder(), $shop, $shop))->rebuild();

        self::assertSame(['page 1' => ['New', []], 'block 3' => ['Gifts', ['hero']]], $shop->kept);
    }
}
