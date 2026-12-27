<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Cache\ChangeWatch;
use Hryvinskyi\ContentSlider\Model\Cache\CleaningPlaceStore;
use Hryvinskyi\ContentSlider\Model\Cache\CleaningSliderStore;
use Hryvinskyi\ContentSlider\Model\Cache\SavedChanges;
use Hryvinskyi\ContentSlider\Model\Cache\SliderTags;
use Hryvinskyi\ContentSlider\Test\Unit\Double\CacheInMemory;
use Hryvinskyi\ContentSlider\Test\Unit\Double\ShopClocks;
use Hryvinskyi\ContentSlider\Test\Unit\Double\WrittenLog;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\PlainParts;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\ChangeInterface;
use PHPUnit\Framework\TestCase;

/**
 * What of the storefront is built again after a write
 */
class SavedChangesTest extends TestCase
{
    /**
     * @var CacheInMemory
     */
    private CacheInMemory $cache;

    /**
     * @var WrittenLog
     */
    private WrittenLog $log;

    /**
     * @var SavedChanges
     */
    private SavedChanges $changes;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->cache = new CacheInMemory();
        $this->log = new WrittenLog();
        $this->changes = new SavedChanges(
            $this->cache,
            new ChangeWatch($this->cache, $this->log),
            $this->cache,
            new ShopClocks('2026-11-26 09:30:00'),
            $this->log
        );
    }

    public function testAWrittenSliderIsBuiltAgainWhereverItIsPrintedAndInThePlacesItStandsIn(): void
    {
        $workshop = new Workshop();
        $sliders = new CleaningSliderStore($workshop->store, new SliderTags(), $this->changes);

        $id = $sliders->put($workshop->slider(['places' => ['home_top', 'cart']]), $this->change());
        $this->cache->commit();
        $own = ['content_slider_' . $id, 'content_slider_place_home_top', 'content_slider_place_cart'];
        self::assertSame(
            [...$own, 'content_slider_missing'],
            $this->cache->cleanedNow(),
            'A page may have named it before it was there.'
        );

        $sliders->put($workshop->slider(['id' => $id, 'places' => ['home_top', 'cart']]), $this->change());
        $this->cache->commit();
        self::assertSame($own, $this->cache->cleanedNow());

        $sliders->remove($id);
        $this->cache->commit();
        self::assertSame(['content_slider_' . $id], $this->cache->cleanedNow());
    }

    public function testAnOrderThatIsWrittenBuildsItsPlaceAgainAndNoOther(): void
    {
        $workshop = new Workshop();
        $places = new CleaningPlaceStore($workshop->store, new SliderTags(), $this->changes);

        $places->putOrder('cart', [2, 1], $this->change());
        $this->cache->commit();

        self::assertSame(['content_slider_place_cart'], $this->cache->cleaned);
    }

    public function testNothingIsCleanedBeforeTheWriteIsThereForEverybody(): void
    {
        $this->changes->clean(['content_slider_1']);
        self::assertSame([], $this->cache->cleaned);

        $this->cache->commit();
        self::assertSame(['content_slider_1'], $this->cache->cleaned);
    }

    public function testACacheThatDoesNotAnswerFailsNoSaveAndIsCleanedByTheNextTick(): void
    {
        $this->changes = new SavedChanges(
            $this->brokenCache(),
            new ChangeWatch($this->cache, $this->log),
            $this->cache,
            new ShopClocks('2026-11-26 09:30:00'),
            $this->log
        );
        $this->changes->clean(['content_slider_1']);
        $this->cache->commit();

        self::assertSame([(int) gmmktime(9, 30, 0, 11, 26, 2026) => ['content_slider_1']], $this->cache->waiting);
        self::assertSame(['error'], $this->log->levels);
    }

    public function testASaveThatIsDoneIsNotFailedWhenTheTagsCannotBeKeptEither(): void
    {
        $changes = new SavedChanges(
            $this->brokenCache(),
            new ChangeWatch($this->brokenCache(), $this->log),
            $this->cache,
            new ShopClocks('2026-11-26 09:30:00'),
            $this->log
        );
        $changes->clean(['content_slider_1']);
        $this->cache->commit();

        self::assertSame(['error', 'error'], $this->log->levels);
    }

    /**
     * Get a cache that does not answer
     *
     * @return CacheInMemory
     */
    private function brokenCache(): CacheInMemory
    {
        $cache = new CacheInMemory();
        $cache->isBroken = true;

        return $cache;
    }

    /**
     * Get a change
     *
     * @return ChangeInterface
     */
    private function change(): ChangeInterface
    {
        return (new PlainParts())->change('Olena', new \DateTimeImmutable('2026-11-26'));
    }
}
