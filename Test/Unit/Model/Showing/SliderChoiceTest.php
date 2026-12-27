<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Showing;

use Hryvinskyi\ContentSlider\Test\Unit\Double\PlacedShop;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopClocks;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which slider and which of its items a visitor sees, and until when
 */
class SliderChoiceTest extends TestCase
{
    /**
     * @param array<string,mixed> $first what is said of the slider that stands first
     * @param string $shown
     * @param string $why where the first one stands, with the day it speaks of
     * @return void
     */
    #[DataProvider('firstSliders')]
    public function testAPlaceShowsTheFirstSliderThatFitsAndNoOther(array $first, string $shown, string $why): void
    {
        $shop = new PlacedShop();
        $shop->add('First', $first);
        $shop->add('Second');

        self::assertSame($shown, $shop->choice->forPlace('home_top', 1, 0)->getSlider()?->getName());
        self::assertSame(
            ['First' => $why, 'Second' => $shown === 'Second' ? 'shown' : 'behind'],
            $this->told($shop->places->forVisitor('home_top', 1, 0))
        );
    }

    /**
     * @return array<string,array{array<string,mixed>, string, string}>
     */
    public static function firstSliders(): array
    {
        return [
            'both fit, so the order says' => [[], 'First', 'shown'],
            'this is its first and its last day' => [
                ['from' => '2026-11-26', 'until' => '2026-11-26'],
                'First',
                'shown',
            ],
            'it is off' => [['on' => false], 'Second', 'off'],
            'it begins tomorrow' => [['from' => '2026-11-27'], 'Second', 'waits 2026-11-27'],
            'yesterday was its last day' => [['until' => '2026-11-25'], 'Second', 'over 2026-11-26'],
            'it is for the other store view' => [['stores' => [2]], 'Second', 'other_store_view'],
            'it is for the other customers' => [['groups' => [1]], 'Second', 'other_customers'],
        ];
    }

    public function testAPlaceWhereNobodyFitsShowsNothing(): void
    {
        $shop = new PlacedShop();
        $shop->add('First', ['on' => false]);
        $shop->add('Second', ['from' => '2026-12-01']);

        self::assertNull($shop->choice->forPlace('home_top', 1, 0)->getSlider());
    }

    public function testASliderNamedInAPageIsHeldToTheSameQuestionsAsOneInAPlace(): void
    {
        $shop = new PlacedShop();
        $slider = $shop->add('Named', ['places' => [], 'groups' => [1]]);

        self::assertNull($shop->choice->forSlider($slider, 1, 0)->getSlider());
        self::assertSame($slider, $shop->choice->forSlider($slider, 1, 1)->getSlider());
    }

    /**
     * @param string $utc
     * @param list<string> $auckland
     * @param list<string> $newYork
     * @return void
     */
    #[DataProvider('moments')]
    public function testAnItemIsShownFromItsFirstDayToItsLastByTheClockOfTheStoreView(
        string $utc,
        array $auckland,
        array $newYork
    ): void {
        $shop = new PlacedShop(new ShopClocks($utc, [1 => 'Pacific/Auckland', 2 => 'America/New_York']));
        $shop->add('Gifts', ['items' => [
            Documents::item(['title' => Documents::text('Always')]),
            Documents::item(['title' => Documents::text('Gifts'), 'from' => '2026-12-01', 'until' => '2026-12-01']),
            Documents::item(['title' => Documents::text('Switched off'), 'shown' => false]),
        ]]);

        self::assertSame([$auckland, $newYork], [$this->itemsIn($shop, 1), $this->itemsIn($shop, 2)]);
    }

    /**
     * @return array<string,array{string, list<string>, list<string>}>
     */
    public static function moments(): array
    {
        return [
            'its day has begun in one of them only' => [
                '2026-11-30 12:00:00',
                ['Always', 'Gifts'],
                ['Always'],
            ],
            'its last day is over in one of them only' => [
                '2026-12-01 12:00:00',
                ['Always'],
                ['Always', 'Gifts'],
            ],
        ];
    }

    public function testAnotherDayCanBeAskedFor(): void
    {
        $shop = new PlacedShop();
        $shop->add('Winter', ['from' => '2026-12-01', 'until' => '2026-12-24']);

        $choice = $shop->choice->forPlace('home_top', 1, 0, '2026-12-05');

        self::assertSame(['Winter', '2026-12-05'], [$choice->getSlider()?->getName(), $choice->getDay()]);
        self::assertNull($choice->getNextChange(), 'What was asked for one day does not change with the clock.');
    }

    /**
     * @param list<array<string,mixed>> $sliders
     * @param string|null $utc
     * @return void
     */
    #[DataProvider('changes')]
    public function testAPlaceChangesByItselfAtTheNextMidnightThatMattersToIt(array $sliders, ?string $utc): void
    {
        $shop = new PlacedShop(new ShopClocks('2026-11-26 09:30:00', [1 => 'Europe/Kyiv']));
        foreach ($sliders as $number => $said) {
            $shop->add('Slider ' . $number, $said);
        }
        $change = $shop->choice->forPlace('home_top', 1, 0)->getNextChange();

        self::assertSame($utc, $change === null ? null : gmdate('Y-m-d H:i', $change));
    }

    /**
     * @return array<string,array{list<array<string,mixed>>, string|null}>
     */
    public static function changes(): array
    {
        $item = static fn (?string $from, ?string $until, bool $isShown = true): array => Documents::item([
            'title' => Documents::text('Item'),
            'from' => $from,
            'until' => $until,
            'shown' => $isShown,
        ]);

        return [
            'nothing has a date' => [[[]], null],
            'a slider begins' => [[['from' => '2026-12-01']], '2026-11-30 22:00'],
            'the day after the last one of a slider' => [[['until' => '2026-11-30']], '2026-11-30 22:00'],
            'an item begins' => [[['items' => [$item('2026-12-03', null)]]], '2026-12-02 22:00'],
            'the day after the last one of an item' => [
                [['items' => [$item(null, '2026-12-03')]]],
                '2026-12-03 22:00',
            ],
            'the first of several, whichever slider it is of' => [
                [['until' => '2026-12-10'], ['items' => [$item('2026-12-03', null), $item('2026-12-02', null)]]],
                '2026-12-01 22:00',
            ],
            'what is gone does not come again' => [[['from' => '2026-11-01', 'until' => '2026-11-25']], null],
            'a slider that is off changes nothing' => [[['on' => false, 'from' => '2026-12-01']], null],
            'nor does one of another store view' => [[['stores' => [2], 'from' => '2026-12-01']], null],
            'nor an item that is switched off' => [[['items' => [$item('2026-12-03', null, false)]]], null],
        ];
    }

    public function testOwnItemsThatASliderKeepsBesideAnotherSourceAreNeitherShownNorWaitedFor(): void
    {
        $shop = new PlacedShop();
        $slider = $shop->workshop->slider([
            'on' => true,
            'source' => 'products',
            'items' => [Documents::item(['title' => Documents::text('Kept'), 'until' => '2026-12-03'])],
        ]);

        self::assertSame([], $shop->items->of($slider, '2026-11-26'));
        self::assertNull($shop->choice->forSlider($slider, 1, 0)->getNextChange());
    }

    /**
     * Get the titles of the items a visitor sees in a store view
     *
     * @param PlacedShop $shop
     * @param int $storeId
     * @return list<string>
     */
    private function itemsIn(PlacedShop $shop, int $storeId): array
    {
        $choice = $shop->choice->forPlace('home_top', $storeId, 0);
        $slider = $choice->getSlider();
        self::assertNotNull($slider);

        return array_map(
            static fn (SliderItemInterface $item): string => $item->getTitle()->getShared(),
            $shop->items->of($slider, $choice->getDay())
        );
    }

    /**
     * Write where each slider stands
     *
     * @param list<StandingInterface> $standings
     * @return array<string,string> by the name
     */
    private function told(array $standings): array
    {
        $told = [];
        foreach ($standings as $standing) {
            $told[$standing->getSlider()->getName()] = trim($standing->getState()->value . ' ' . $standing->getDay());
        }

        return $told;
    }
}
