<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model\Overview;

use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlaceAfterInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderLookInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRowsInterface;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * What the shop tells of its sliders, put together from its tables
 */
#[
    DbIsolation(true),
    DataFixture(
        PageFixture::class,
        ['title' => 'Autumn', 'identifier' => 'slider-autumn', 'content' => '{{content_slider id="hero"}}']
    )
]
class OverviewTest extends SliderTestCase
{
    public function testASliderIsToldWithItsPlacesAndPagesInTheListAndBeforeItIsDeleted(): void
    {
        $hero = $this->save(['name' => 'Hero', 'on' => true, 'places' => ['told']]);
        $this->save(['name' => 'Bags', 'on' => true, 'places' => ['told'], 'from' => '2999-01-05']);

        self::assertSame(
            [
                'Bags waits 2999-01-05, 0 items, 2 of 2 in told after Hero, on no page',
                'Hero shown, 0 items, 1 of 2 in told before Bags, on Autumn',
            ],
            $this->rows()
        );

        $leaving = $this->service(SliderLookInterface::class)->beforeDelete($hero->getId());
        self::assertSame(['told later Bags 2999-01-05'], array_map(
            static fn (PlaceAfterInterface $place): string => implode(' ', [
                $place->getPlaceCode(),
                $place->getOutcome()->value,
                $place->getSlider()?->getName(),
                $place->getDay(),
            ]),
            $leaving->getPlaces()
        ));
        self::assertSame('Autumn', $this->titles($leaving->getPages()));
    }

    /**
     * Get what the rows of the two sliders say
     *
     * @return list<string>
     */
    private function rows(): array
    {
        $told = [];
        foreach ($this->service(SliderRowsInterface::class)->getAll() as $row) {
            $name = $row->getSlider()->getName();
            if (in_array($name, ['Hero', 'Bags'], true)) {
                $told[] = sprintf(
                    '%s, %d items, %s, on %s',
                    trim($name . ' ' . $row->getState()->value . ' ' . $row->getStateDay()),
                    $row->getItemCount(),
                    implode(' and ', array_map($this->rank(...), $row->getPlaces())),
                    $this->titles($row->getPages())
                );
            }
        }

        return $told;
    }

    /**
     * Get where a slider stands in a place
     *
     * @param PlacedInterface $placed
     * @return string
     */
    private function rank(PlacedInterface $placed): string
    {
        $previous = $placed->getPrevious();
        $next = $placed->getNext();

        return sprintf('%d of %d in %s', $placed->getNumber(), $placed->getCount(), $placed->getPlaceCode())
            . ($previous === null ? '' : ' after ' . $previous->getName())
            . ($next === null ? '' : ' before ' . $next->getName());
    }

    /**
     * Get the titles of pages
     *
     * @param list<PageUseInterface> $pages
     * @return string
     */
    private function titles(array $pages): string
    {
        $titles = array_map(static fn (PageUseInterface $use): string => $use->getTitle(), $pages);

        return $titles === [] ? 'no page' : implode(', ', $titles);
    }
}
