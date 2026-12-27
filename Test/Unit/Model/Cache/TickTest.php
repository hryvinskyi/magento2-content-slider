<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Cache\ChangeWatch;
use Hryvinskyi\ContentSlider\Model\Cache\Tick;
use Hryvinskyi\ContentSlider\Test\Unit\Double\CacheInMemory;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopClocks;
use Hryvinskyi\ContentSlider\Test\Unit\Double\WrittenLog;
use PHPUnit\Framework\TestCase;

/**
 * What is cleaned when its moment has come
 */
class TickTest extends TestCase
{
    private const MIDNIGHT = 1796083200;

    /**
     * @var CacheInMemory
     */
    private CacheInMemory $cache;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->cache = new CacheInMemory();
    }

    public function testWhatIsWatchedIsCleanedWhenItsMomentComesAndOnceMoreForAPageThatWasBeingBuilt(): void
    {
        $watch = new ChangeWatch($this->cache, new WrittenLog());
        $watch->watch(['content_slider_1', 'content_slider_place_cart'], self::MIDNIGHT);
        $watch->watch(['content_slider_2'], self::MIDNIGHT + 86400);

        $cleaned = [];
        foreach (['23:59:59' => -1, '00:00:00' => 0, '00:01:00' => 60, '00:02:00' => 120] as $time => $seconds) {
            $this->tickAt(self::MIDNIGHT + $seconds);
            $cleaned[$time] = $this->cache->cleanedNow();
        }

        $due = ['content_slider_1', 'content_slider_place_cart'];
        self::assertSame(
            ['23:59:59' => [], '00:00:00' => $due, '00:01:00' => $due, '00:02:00' => []],
            $cleaned
        );
    }

    public function testWhatCouldNotBeCleanedWaitsForTheNextTickHoweverLateItIs(): void
    {
        $this->cache->add(['content_slider_1'], self::MIDNIGHT);
        $this->cache->isBroken = true;
        try {
            $this->tickAt(self::MIDNIGHT + 3600);
            self::fail('A cache that does not answer is a failure of the job.');
        } catch (\RuntimeException) {
            $this->cache->isBroken = false;
        }

        $this->tickAt(self::MIDNIGHT + 7200);

        self::assertSame(['content_slider_1'], $this->cache->cleaned);
    }

    public function testAPageIsPrintedAlthoughItsMomentCouldNotBeKept(): void
    {
        $log = new WrittenLog();
        $this->cache->isBroken = true;

        (new ChangeWatch($this->cache, $log))->watch(['content_slider_1'], self::MIDNIGHT);

        self::assertSame(['error'], $log->levels);
    }

    /**
     * Let the job of a minute run
     *
     * @param int $moment
     * @return void
     */
    private function tickAt(int $moment): void
    {
        (new Tick($this->cache, $this->cache, new ShopClocks(gmdate('Y-m-d H:i:s', $moment))))->run();
    }
}
