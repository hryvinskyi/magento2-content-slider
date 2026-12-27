<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Showing\Fit;
use Hryvinskyi\ContentSlider\Model\Showing\NextChange;
use Hryvinskyi\ContentSlider\Model\Showing\PlaceSliders;
use Hryvinskyi\ContentSlider\Model\Showing\PlaceStandings;
use Hryvinskyi\ContentSlider\Model\Showing\ShownItems;
use Hryvinskyi\ContentSlider\Model\Showing\SliderChoice;
use Hryvinskyi\ContentSlider\Model\Showing\Standings;
use Hryvinskyi\ContentSlider\Model\Showing\StoreDays;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\VisitorsInterface;

/**
 * A shop with two store views and two customer groups whose sliders stand in places
 */
class PlacedShop
{
    /**
     * @var Workshop
     */
    public readonly Workshop $workshop;

    /**
     * @var StoreDays
     */
    public readonly StoreDays $days;

    /**
     * @var ShownItems
     */
    public readonly ShownItems $items;

    /**
     * @var SliderChoice
     */
    public readonly SliderChoice $choice;

    /**
     * @var Standings
     */
    public readonly Standings $standings;

    /**
     * @var PlaceStandings
     */
    public readonly PlaceStandings $places;

    /**
     * @param ShopClocks $clocks
     */
    public function __construct(ShopClocks $clocks = new ShopClocks('2026-11-26 09:30:00'))
    {
        $this->workshop = new Workshop();
        $this->days = new StoreDays($clocks);
        $this->items = new ShownItems();
        $answers = new PlainAnswerFactory();
        $fit = new Fit();
        $store = $this->workshop->store;
        $sliders = new PlaceSliders($store, $store);
        $this->choice = new SliderChoice($sliders, $fit, new NextChange($this->days), $this->days, $answers);
        $this->standings = new Standings($fit, $this->visitors(), $answers);
        $this->places = new PlaceStandings($sliders, $this->standings, $this->days);
    }

    /**
     * Save a slider that is on and stands at the top of the home page
     *
     * @param string $name
     * @param array<string,mixed> $said what else differs from an empty slider
     * @return SliderInterface as the shop has it
     */
    public function add(string $name, array $said = []): SliderInterface
    {
        return $this->workshop->sliders->save(
            $this->workshop->slider(['name' => $name, 'on' => true, 'places' => ['home_top'], ...$said]),
            'Olena'
        );
    }

    /**
     * Get everybody who can come
     *
     * @return VisitorsInterface
     */
    private function visitors(): VisitorsInterface
    {
        return new class implements VisitorsInterface {
            /**
             * @inheritDoc
             */
            public function getAll(): array
            {
                return [
                    ['store' => 1, 'group' => 0],
                    ['store' => 1, 'group' => 1],
                    ['store' => 2, 'group' => 0],
                    ['store' => 2, 'group' => 1],
                ];
            }
        };
    }
}
