<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Link;

use Hryvinskyi\ContentSlider\Model\Address\AddressRule;
use Hryvinskyi\ContentSlider\Model\Data\ItemLink;
use Hryvinskyi\ContentSlider\Model\Link\AddressTarget;
use Hryvinskyi\ContentSlider\Model\Link\LinkTargets;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainFindings;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopHome;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopTargets;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use PHPUnit\Framework\TestCase;

/**
 * Links of several kinds, read together
 */
class LinkTargetsTest extends TestCase
{
    public function testEachKindIsAskedOnceAndEachLinkGetsItsOwnTarget(): void
    {
        $categories = new ShopTargets('category', ['14' => LinkState::Open, '15' => LinkState::Open]);
        $products = new ShopTargets('product', ['14' => LinkState::Hidden]);
        $read = (new LinkTargets(['category' => $categories, 'product' => $products]))->read([
            1 => new ItemLink('category', '15'),
            2 => new ItemLink('product', '14'),
            4 => new ItemLink('category', '14'),
            5 => new ItemLink('category', '15'),
            6 => new ItemLink('category', ''),
            7 => new ItemLink('gone', '14'),
        ], 3);
        ksort($read);

        self::assertSame(
            [
                1 => 'https://shop.test/15',
                2 => '',
                4 => 'https://shop.test/14',
                5 => 'https://shop.test/15',
            ],
            array_map(static fn (LinkedTargetInterface $target): string => $target->getAddress(), $read)
        );
        self::assertSame([['15, 14 for 3'], ['14 for 3']], [$categories->asked, $products->asked]);
    }

    public function testAnAddressASourceGaveGoesThroughTheSameRule(): void
    {
        $links = new LinkTargets([
            'address' => new AddressTarget(new AddressRule(), new ShopHome(), new PlainFindings()),
        ]);

        self::assertSame(
            ['https://shop.test/weekender.html', ''],
            [
                $links->readAddress('https://shop.test/weekender.html', 2)->getAddress(),
                $links->readAddress('data:text/html,x', 2)->getAddress(),
            ]
        );
    }
}
