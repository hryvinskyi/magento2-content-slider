<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Link;

use Hryvinskyi\ContentSlider\Model\Address\AddressRule;
use Hryvinskyi\ContentSlider\Model\Link\AddressTarget;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainFindings;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopHome;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * How an address a person typed, or a source gave, is printed
 */
class AddressTargetTest extends TestCase
{
    /**
     * @param string $written
     * @param string $printed '' for no link
     * @return void
     */
    #[DataProvider('addresses')]
    public function testAnAddressIsPrintedOnlyWhenALinkMayHaveIt(string $written, string $printed): void
    {
        $kind = new AddressTarget(new AddressRule(), new ShopHome(), new PlainFindings());

        self::assertSame($printed, $kind->read([$written], 2)[0]->getAddress());
    }

    /**
     * @return array<string,array{string,string}>
     */
    public static function addresses(): array
    {
        return [
            'one with a scheme' => ['https://example.com/a', 'https://example.com/a'],
            'signs that are not seen around it' => [" \x01https://example.com/a\n", 'https://example.com/a'],
            'one that is no page' => ['mailto:shop@example.com', 'mailto:shop@example.com'],
            'a page of the shop' => ['bags.html', 'https://shop.test/view2/bags.html'],
            'a page of the shop, with a colon further on' => [
                'bags.html?at=10:30',
                'https://shop.test/view2/bags.html?at=10:30',
            ],
            'one from the root of the host' => ['/bags.html', '/bags.html'],
            'a place on the page' => ['#news', '#news'],
            'the same page with a question' => ['?sort=price', '?sort=price'],
            'a script' => ["java\tscript:alert(1)", ''],
        ];
    }
}
