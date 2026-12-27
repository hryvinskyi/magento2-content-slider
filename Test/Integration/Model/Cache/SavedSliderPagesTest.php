<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model\Cache;

use Hryvinskyi\ContentSlider\Model\Store\Database;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderActionsInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;
use Magento\PageCache\Model\Cache\Type as PageCache;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Which pages of the page cache are built again after a slider is saved
 *
 * What is written has to be committed for that, so nothing here is undone by the database: each test takes its sliders
 * away itself, and stands them in places no other test names.
 */
#[DbIsolation(false), Cache('full_page', true)]
class SavedSliderPagesTest extends SliderTestCase
{
    private const PLACES = ['cached_top', 'cached_foot', 'cached_side'];

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        foreach ($this->service(SliderListInterface::class)->getAll() as $slider) {
            if (str_starts_with($slider->getName(), 'Cached ')) {
                $this->service(SliderActionsInterface::class)->delete($slider->getId(), 'Olena');
            }
        }
        $database = $this->service(Database::class);
        $database->connection()->delete($database->table('_place_change'), ['place IN (?)' => self::PLACES]);
        foreach (self::PLACES as $place) {
            $this->service(PageCache::class)->remove($this->pageOf($place));
        }
        parent::tearDown();
    }

    public function testASliderThatMovesBuildsThePagesOfBothPlacesAgainAndNoOther(): void
    {
        $slider = $this->save(['name' => 'Cached one', 'on' => true, 'places' => ['cached_top']]);
        $this->cachePages();

        $this->resave($slider, ['places' => ['cached_foot']]);

        self::assertSame(['cached_side'], $this->pagesStillCached());
    }

    public function testASliderThatIsSwitchedOffLeavesOnlyThePagesOfItsPlace(): void
    {
        $slider = $this->save(['name' => 'Cached one', 'on' => true, 'places' => ['cached_top']]);
        $this->cachePages();

        $this->service(SliderActionsInterface::class)->switch($slider->getId(), false, 'Olena');

        self::assertSame(['cached_foot', 'cached_side'], $this->pagesStillCached());
    }

    public function testANewOrderBuildsThePagesOfThePlaceAgainAndNotThoseWhereTheOtherSliderStandsToo(): void
    {
        $first = $this->save(['name' => 'Cached one', 'on' => true, 'places' => ['cached_top', 'cached_side']]);
        $second = $this->save(['name' => 'Cached two', 'on' => true, 'places' => ['cached_top']]);
        $this->cachePages();

        $this->resave($second, ['orders' => [[
            'place' => 'cached_top',
            'seen' => [$first->getId(), $second->getId()],
            'wanted' => [$second->getId(), $first->getId()],
        ]]]);

        self::assertSame(['cached_foot', 'cached_side'], $this->pagesStillCached());
    }

    public function testNoPageIsBuiltAgainBeforeTheTransactionAroundASaveIsOver(): void
    {
        $slider = $this->save(['name' => 'Cached one', 'on' => true, 'places' => ['cached_top']]);
        $this->cachePages();
        $connection = $this->service(Database::class)->connection();

        $connection->beginTransaction();
        $this->switchOff($slider);
        $inside = $this->pagesStillCached();
        $connection->rollBack();
        $afterUndo = $this->pagesStillCached();
        $connection->beginTransaction();
        $this->switchOff($slider);
        $connection->commit();

        self::assertSame(
            [self::PLACES, self::PLACES, ['cached_foot', 'cached_side']],
            [$inside, $afterUndo, $this->pagesStillCached()]
        );
    }

    /**
     * Switch a slider off
     *
     * @param SliderInterface $slider
     * @return void
     */
    private function switchOff(SliderInterface $slider): void
    {
        $this->service(SliderActionsInterface::class)->switch($slider->getId(), false, 'Olena');
    }

    /**
     * Put a page for each place into the page cache, with the tag of the place
     *
     * @return void
     */
    private function cachePages(): void
    {
        foreach (self::PLACES as $place) {
            $this->service(PageCache::class)->save('page', $this->pageOf($place), ['content_slider_place_' . $place]);
        }
        self::assertSame(self::PLACES, $this->pagesStillCached(), 'The page cache holds the pages.');
    }

    /**
     * Get the places whose page is in the page cache
     *
     * @return list<string>
     */
    private function pagesStillCached(): array
    {
        return array_values(array_filter(
            self::PLACES,
            fn (string $place): bool => $this->service(PageCache::class)->load($this->pageOf($place)) !== false
        ));
    }

    /**
     * Get the name a page is cached under
     *
     * @param string $place
     * @return string
     */
    private function pageOf(string $place): string
    {
        return 'content_slider_test_page_' . $place;
    }
}
