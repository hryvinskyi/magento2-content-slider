<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Showing;

use Hryvinskyi\ContentSlider\Test\Unit\Double\PlacedShop;
use Hryvinskyi\ContentSliderApi\Api\Data\StandingInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a person who orders a place is told about each slider there, whoever may come to the shop
 */
class StandingsTest extends TestCase
{
    /**
     * @param array<string,array<string,mixed>> $sliders what is said of each, by its name, the first one first
     * @param array<string,string> $told
     * @return void
     */
    #[DataProvider('places')]
    public function testEachSliderOfAPlaceSaysWhetherAnybodySeesItToday(array $sliders, array $told): void
    {
        $shop = new PlacedShop();
        foreach ($sliders as $name => $said) {
            $shop->add($name, $said);
        }

        self::assertSame($told, array_combine(
            array_keys($sliders),
            array_map(static fn (StandingInterface $standing): string => trim(sprintf(
                '%s %s%s',
                $standing->getState()->value,
                $standing->getDay(),
                $standing->takesPlace() ? ' takes the place' : ''
            )), $shop->places->forEverybody('home_top'))
        ));
    }

    /**
     * @return array<string,array{array<string,array<string,mixed>>, array<string,string>}>
     */
    public static function places(): array
    {
        return [
            'each is seen in a store view' => [
                ['One' => ['stores' => [1]], 'Two' => []],
                ['One' => 'shown', 'Two' => 'shown'],
            ],
            'two together leave nobody for the third' => [
                ['One' => ['stores' => [1]], 'Two' => ['stores' => [2]], 'Three' => []],
                ['One' => 'shown', 'Two' => 'shown', 'Three' => 'behind'],
            ],
            'a slider whose store views are all gone is for nobody' => [
                ['One' => ['stores' => []], 'Two' => []],
                ['One' => 'other_store_view', 'Two' => 'shown'],
            ],
            'one that waits behind one without an end does not get the place by its day' => [
                ['Home' => [], 'Winter' => ['from' => '2026-12-01']],
                ['Home' => 'shown', 'Winter' => 'waits 2026-12-01'],
            ],
            'one that waits in front takes it' => [
                ['Winter' => ['from' => '2026-12-01'], 'Home' => []],
                ['Winter' => 'waits 2026-12-01 takes the place', 'Home' => 'shown'],
            ],
            'so does one behind another that is over by then' => [
                ['Home' => ['until' => '2026-11-30'], 'Winter' => ['from' => '2026-12-01']],
                ['Home' => 'shown', 'Winter' => 'waits 2026-12-01 takes the place'],
            ],
        ];
    }
}
