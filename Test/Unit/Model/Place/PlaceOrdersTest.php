<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Place;

use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Exception\InvalidDocumentException;
use Hryvinskyi\ContentSliderApi\Api\Exception\SliderChangedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a save does to the order of the places a slider stands in
 */
class PlaceOrdersTest extends TestCase
{
    /**
     * @var Workshop
     */
    private Workshop $shop;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->shop = new Workshop();
        foreach (['One', 'Two', 'Three'] as $name) {
            $this->shop->sliders->save($this->shop->slider(['name' => $name, 'places' => ['home']]), 'Olena');
        }
    }

    public function testASliderComesLastWhereNobodySaidMoreAndLeavesWhereItIsTakenOut(): void
    {
        $this->shop->sliders->save($this->shop->changed(2, ['places' => ['cart']]), 'Olena');

        self::assertSame([[1, 3], [2]], [$this->shop->store->getOrder('home'), $this->shop->store->getOrder('cart')]);
    }

    public function testANewSliderTakesTheRankItWasGiven(): void
    {
        $order = ['place' => 'home', 'seen' => [1, 2, 3], 'wanted' => [3, 0, 1, 2]];
        $new = $this->shop->slider(['name' => 'Four', 'places' => ['home'], 'orders' => [$order]]);
        $id = $this->shop->sliders->save($new, 'Olena')->getId();

        self::assertSame([3, $id, 1, 2], $this->shop->store->getOrder('home'));
    }

    public function testAnOrderSomebodyElseChangedMeanwhileIsNotWrittenOver(): void
    {
        $opened = $this->shop->changed(1, [
            'name' => 'Uno',
            'orders' => [['place' => 'home', 'seen' => [1, 2, 3], 'wanted' => [3, 2, 1]]],
        ]);
        $this->shop->sliders->save($this->shop->changed(3, ['places' => []]), 'Andrii');
        try {
            $this->shop->sliders->save($opened, 'Olena');
            self::fail('The order was written over.');
        } catch (SliderChangedException $refusal) {
            self::assertSame(['home', 'Andrii'], [$refusal->getPlace(), $refusal->getChange()->getPerson()]);
            self::assertStringContainsString('the order at Home page · At the top.', $refusal->getMessage());
        }
        self::assertSame('One', $this->shop->stored(1)->getName());
    }

    public function testAnOrderSeenWhereNothingEverStoodIsRefused(): void
    {
        $order = ['place' => 'cart', 'seen' => [9], 'wanted' => [1]];

        $this->expectException(InvalidDocumentException::class);
        $this->shop->sliders->save($this->shop->changed(1, ['places' => ['cart'], 'orders' => [$order]]), 'Olena');
    }

    /**
     * @param list<int> $wanted
     * @return void
     */
    #[DataProvider('wrongOrders')]
    public function testAnOrderOfOtherSlidersThanThoseThatStandThereIsRefused(array $wanted): void
    {
        $order = ['place' => 'home', 'seen' => [1, 2, 3], 'wanted' => $wanted];

        $this->expectException(InvalidDocumentException::class);
        $this->shop->sliders->save($this->shop->changed(1, ['orders' => [$order]]), 'Olena');
    }

    /**
     * @return array<string,array{list<int>}>
     */
    public static function wrongOrders(): array
    {
        return [
            'one is lost' => [[1, 2]],
            'one is added' => [[1, 2, 3, 9]],
            'one stands there twice' => [[1, 2, 3, 3]],
        ];
    }
}
