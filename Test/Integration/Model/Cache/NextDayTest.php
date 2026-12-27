<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model\Cache;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\ContentSlider\Model\Cache\Tick;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\ChangeWatchInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\ShownItemsInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderChoiceInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderTagsInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * A page of the page cache when the day changes
 */
#[
    DbIsolation(true),
    Cache('full_page', true)
]
class NextDayTest extends SliderTestCase
{
    private const PAGE = 'content_slider_test_page';
    private const PLACE = 'home_top';

    /**
     * @var list<FixedUtcTime>
     */
    private array $clocks = [];

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        foreach (array_reverse($this->clocks) as $clock) {
            $clock->restore();
        }
        $this->service(PageCache::class)->remove(self::PAGE);
        parent::tearDown();
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', ScopeInterface::SCOPE_STORE, 'default')]
    public function testACachedPageShowsAnItemFromTheMidnightOfTheStoreViewWithoutAnybodysAction(): void
    {
        $this->sliderWithGiftsFromTheFirstOfDecember();

        $seen = [];
        foreach (['2026-11-30 21:30:00', '2026-11-30 21:59:59', '2026-11-30 22:00:30'] as $utc) {
            $this->minuteAt($utc);
            $seen[$utc] = $this->visit($utc);
        }

        self::assertSame([
            '2026-11-30 21:30:00' => 'Autumn, printed at 2026-11-30 21:30:00',
            '2026-11-30 21:59:59' => 'Autumn, printed at 2026-11-30 21:30:00',
            '2026-11-30 22:00:30' => 'Autumn, Gifts, printed at 2026-11-30 22:00:30',
        ], $seen);
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', ScopeInterface::SCOPE_STORE, 'default')]
    public function testAPageThatWasBeingPrintedAtMidnightIsBuiltAgainAMinuteLater(): void
    {
        $this->sliderWithGiftsFromTheFirstOfDecember();
        $this->minuteAt('2026-11-30 21:59:59');
        $ofTheDayBefore = $this->visit('2026-11-30 21:59:59');

        $this->minuteAt('2026-11-30 22:00:00');
        $this->service(PageCache::class)->save(
            $ofTheDayBefore,
            self::PAGE,
            [$this->service(SliderTagsInterface::class)->ofPlace(self::PLACE)]
        );
        $this->minuteAt('2026-11-30 22:01:00');

        self::assertSame(
            'Autumn, Gifts, printed at 2026-11-30 22:01:00',
            $this->visit('2026-11-30 22:01:00')
        );
    }

    /**
     * Save a slider with an item for every day and one that begins on 1 December
     *
     * @return void
     */
    private function sliderWithGiftsFromTheFirstOfDecember(): void
    {
        $this->clocks[] = FixedUtcTime::setTo('2026-11-30 21:30:00');
        $this->save(['on' => true, 'places' => [self::PLACE], 'items' => [
            Documents::item(['title' => Documents::text('Autumn')]),
            Documents::item(['title' => Documents::text('Gifts'), 'from' => '2026-12-01']),
        ]]);
    }

    /**
     * Let a moment come, and the job of every minute run at it
     *
     * @param string $utc
     * @return void
     */
    private function minuteAt(string $utc): void
    {
        $this->clocks[] = FixedUtcTime::setTo($utc);
        $job = Bootstrap::getObjectManager()->create(Tick::class);
        self::assertInstanceOf(Tick::class, $job);
        $job->run();
    }

    /**
     * Visit a page with the place: it comes from the page cache, or is printed and put there
     *
     * @param string $utc
     * @return string
     */
    private function visit(string $utc): string
    {
        $pages = $this->service(PageCache::class);
        $cached = $pages->load(self::PAGE);
        if (is_string($cached)) {
            return $cached;
        }
        $choice = $this->service(SliderChoiceInterface::class)->forPlace(self::PLACE, 1, 0);
        $slider = $choice->getSlider();
        self::assertNotNull($slider);
        $tags = $this->service(SliderTagsInterface::class);
        $named = [$tags->ofPlace(self::PLACE), $tags->ofSlider($slider->getId())];
        $titles = array_map(
            static fn (SliderItemInterface $item): string => $item->getTitle()->getShared(),
            $this->service(ShownItemsInterface::class)->of($slider, $choice->getDay())
        );
        $this->service(ChangeWatchInterface::class)->watch($named, (int) $choice->getNextChange());
        $page = implode(', ', $titles) . ', printed at ' . $utc;
        $pages->save($page, self::PAGE, $named);

        return $page;
    }
}
