<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Overview;

use Hryvinskyi\ContentSlider\Model\Overview\SliderLook;
use Hryvinskyi\ContentSlider\Model\Place\PlacePool;
use Hryvinskyi\ContentSlider\Test\Unit\Double\NamedInPages;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlacedShop;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainAnswerFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a person is told before a slider is deleted
 */
class SliderLookTest extends TestCase
{
    /**
     * @param array<string,array<string,mixed>> $sliders by their names, the first one first
     * @param string $after what the place shows without Home hero
     * @return void
     */
    #[DataProvider('places')]
    public function testAPlaceSaysWhatItShowsWithoutTheSlider(array $sliders, string $after): void
    {
        $shop = new PlacedShop();
        $leaving = 0;
        foreach ($sliders as $name => $said) {
            $id = $shop->add($name, $said)->getId();
            $leaving = $name === 'Home hero' ? $id : $leaving;
        }

        $place = $this->look($shop)->beforeDelete($leaving)->getPlaces()[0];

        self::assertSame($after, implode(' ', array_filter([
            $place->getPlaceCode(),
            $place->getOutcome()->value,
            $place->getSlider()?->getName(),
            $place->getDay(),
        ])));
    }

    /**
     * @return array<string,array{array<string,array<string,mixed>>, string}>
     */
    public static function places(): array
    {
        $hero = ['Home hero' => []];

        return [
            'the next one waits for its day' => [
                $hero + ['Winter hero' => ['from' => '2026-12-01']],
                'home_top later Winter hero 2026-12-01',
            ],
            'the soonest of several that wait' => [
                $hero + ['New Year' => ['from' => '2026-12-28'], 'Winter hero' => ['from' => '2026-12-01']],
                'home_top later Winter hero 2026-12-01',
            ],
            'the next one is ready' => [$hero + ['Bags' => []], 'home_top another Bags'],
            'nobody else stands there' => [$hero, 'home_top empty'],
            'the others will never be shown' => [
                $hero + ['Off' => ['on' => false], 'Over' => ['until' => '2026-11-25']],
                'home_top empty',
            ],
            'the next one is for another store view than the one it is seen in' => [
                ['Home hero' => ['stores' => [1]], 'Bags' => ['stores' => [2]]],
                'home_top empty',
            ],
            'nobody sees it there now' => [['Bags' => []] + $hero, 'home_top same'],
        ];
    }

    public function testThePagesThatNameTheSliderAreTold(): void
    {
        $shop = new PlacedShop();
        $slider = $shop->add('Home hero', ['places' => []]);

        $look = $this->look($shop, ['home-hero' => ['Autumn']])->beforeDelete($slider->getId());

        self::assertSame([[], 'Autumn'], [$look->getPlaces(), $look->getPages()[0]->getTitle()]);
    }

    public function testASliderThatIsGoneAlreadyIsNotLookedAt(): void
    {
        $this->expectException(NoSuchEntityException::class);
        $this->look(new PlacedShop())->beforeDelete(7);
    }

    /**
     * Get the look at a shop
     *
     * @param PlacedShop $shop
     * @param array<string,list<string>> $pages the titles of pages by the code of the slider they name
     * @return SliderLook
     */
    private function look(PlacedShop $shop, array $pages = []): SliderLook
    {
        $store = $shop->workshop->store;

        return new SliderLook(
            $store,
            $store,
            $shop->standings,
            new PlacePool([]),
            new NamedInPages($pages),
            $shop->days,
            new PlainAnswerFactory()
        );
    }
}
