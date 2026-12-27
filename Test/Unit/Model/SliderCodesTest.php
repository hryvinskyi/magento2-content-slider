<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model;

use Hryvinskyi\ContentSlider\Model\SliderCodes;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopConfig;
use Magento\Framework\Filter\Translit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The code a page names a slider by, made of the name a person gave it
 */
class SliderCodesTest extends TestCase
{
    /**
     * @param string $name
     * @param string $code
     * @return void
     */
    #[DataProvider('names')]
    public function testACodeIsMadeOfAName(string $name, string $code): void
    {
        $codes = new SliderCodes($this->createStub(SliderStoreInterface::class), new Translit(new ShopConfig([])));

        self::assertSame($code, $codes->fromName($name));
    }

    /**
     * @return array<string,array{string,string}>
     */
    public static function names(): array
    {
        return [
            'signs between words make one dash, and none at the ends' => [' Home — hero / 2026! ', 'home-hero-2026'],
            'another alphabet is written in Latin first' => ['Осінь', 'osin'],
            'an accent goes, its letter stays' => ['Smørrebrød à la carte', 'smorrebrod-a-la-carte'],
            'a long name is cut at the last sign a code can have, not at a dash' => [
                str_repeat('a', 63) . ' ' . str_repeat('b', 10),
                str_repeat('a', 63),
            ],
            'nothing a code can be made of' => ['💡 !', ''],
        ];
    }
}
