<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Place;

use Hryvinskyi\ContentSlider\Model\Place\Place;
use Hryvinskyi\ContentSlider\Model\Place\PlaceNames;
use Hryvinskyi\ContentSlider\Model\Place\PlacePool;
use PHPUnit\Framework\TestCase;

/**
 * The places that themes and modules offer
 */
class PlacePoolTest extends TestCase
{
    /**
     * @var PlacePool
     */
    private PlacePool $places;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->places = new PlacePool([
            'cart' => new Place('cart', 'Cart', 'Under the items', 'shopping_cart', 50),
            'home_top' => new Place(
                'home_top',
                'Home page',
                'At the top',
                'home',
                10,
                'at the top of the home page',
                'the home page'
            ),
        ]);
    }

    public function testPlacesAreOfferedInTheirOwnOrderWhicheverModuleCameFirst(): void
    {
        self::assertSame(['home_top', 'cart'], array_keys($this->places->getAll()));
    }

    public function testAPlaceIsCalledByItsPageAndPositionAndOneNobodyOffersAnyMoreByItsCode(): void
    {
        $names = new PlaceNames($this->places);

        self::assertSame(
            ['Home page · At the top', 'old_theme_top'],
            [$names->of('home_top'), $names->of('old_theme_top')]
        );
    }

    public function testAPlaceWithoutWordsForASentenceIsCalledByItsNamesThere(): void
    {
        $home = $this->places->get('home_top');
        $cart = $this->places->get('cart');

        self::assertSame(
            ['at the top of the home page', 'the home page', 'in the place “Cart · Under the items”', 'the page “Cart”'],
            [
                $home->getWhereInSentence(),
                $home->getPageInSentence(),
                $cart->getWhereInSentence(),
                $cart->getPageInSentence(),
            ]
        );
    }
}
