<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model;

use Hryvinskyi\ContentSlider\Model\Data\SliderPartsInterface;
use Hryvinskyi\ContentSlider\Model\Store\CodeTakenException;
use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSlider\Model\Showing\PlaceSliders;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderActionsInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderDocumentInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderListInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderRepositoryInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * What the shop keeps of a slider, and what goes with it
 */
#[DbIsolation(true)]
class KeptSliderTest extends SliderTestCase
{
    private const TABLES = ['_item', '_item_text', '_text', '_store', '_group', '_place'];

    public function testASliderIsReadAsItWasGiven(): void
    {
        $second = $this->secondStoreView();
        $given = $this->everything($second);

        $saved = $this->save($given);

        $kept = $this->service(SliderRepositoryInterface::class)->getByCode('forar-hjem');
        self::assertSame($saved->getId(), $kept->getId());
        self::assertSame(1, $kept->getRevision());
        self::assertSame($this->words($given), $this->words($this->said($kept)));
    }

    public function testASharedTextThatChangesReachesOnlyTheStoreViewsThatFollowIt(): void
    {
        $second = $this->secondStoreView();
        $slider = $this->save([
            'heading' => Documents::text('News', [$second => 'Nyheder']),
            'label' => Documents::text('News of the shop', [$second => 'Butikkens nyheder']),
        ]);
        $read = static fn (SliderInterface $slider, int $storeId): array => [
            $slider->getHeading()->forStore($storeId),
            $slider->getScreenReaderName()->forStore($storeId),
        ];
        self::assertSame(['News', 'News of the shop'], $read($slider, 1));
        self::assertSame(['Nyheder', 'Butikkens nyheder'], $read($slider, $second));

        $this->resave($slider, [
            'heading' => Documents::text('Autumn', [$second => 'Nyheder']),
            'label' => Documents::text('Autumn in the shop', [$second => 'Butikkens nyheder']),
        ]);

        $kept = $this->stored($slider);
        self::assertSame(['Autumn', 'Autumn in the shop'], $read($kept, 1));
        self::assertSame(['Nyheder', 'Butikkens nyheder'], $read($kept, $second));
    }

    public function testACopyHasEverythingButThePlacesAndIsOff(): void
    {
        $slider = $this->save($this->everything($this->secondStoreView()));

        $copy = $this->service(SliderActionsInterface::class)->duplicate($slider->getId(), 'Petro');

        self::assertNotSame($slider->getId(), $copy->getId());
        self::assertSame('forar-hjem-copy', $copy->getCode());
        self::assertSame(
            array_replace(
                $this->words($this->said($slider)),
                ['name' => '"Forår — “Hjem” 💡 (copy)"', 'on' => 'false', 'places' => '[]']
            ),
            $this->words($this->said($this->stored($copy)))
        );
        self::assertSame([], array_intersect($this->itemIds($slider), $this->itemIds($copy)));
        self::assertEquals($slider, $this->stored($slider), 'The slider itself stays as it is.');
    }

    public function testADeletedSliderLeavesNothing(): void
    {
        $slider = $this->save($this->everything($this->secondStoreView()));
        $other = $this->save(['name' => 'Other', 'places' => ['home_top']]);
        self::assertNotContains(0, $this->rowsOf($slider), 'Every table has something of the slider.');

        $this->service(SliderActionsInterface::class)->delete($slider->getId(), 'Petro');

        self::assertSame(array_fill_keys(self::TABLES, 0), $this->rowsOf($slider));
        self::assertSame([$other->getId()], $this->service(SliderListInterface::class)->getOrder('home_top'));
    }

    public function testTheListHasTheSlidersByNameEachWithItsOwnItems(): void
    {
        $item = static fn (string $title): array => Documents::item(['title' => Documents::text($title)]);
        $this->save(['name' => 'B', 'items' => [$item('b1'), $item('b2')]]);
        $this->save(['name' => 'A', 'items' => [$item('a1')]]);

        $rows = [];
        foreach ($this->service(SliderListInterface::class)->getAll() as $slider) {
            foreach ($slider->getItems() as $shown) {
                $rows[] = $slider->getName() . ' ' . $shown->getTitle()->getShared();
            }
        }

        self::assertSame(['A a1', 'B b1', 'B b2'], $rows);
    }

    public function testTheListCostsTheSameQueriesHoweverManySlidersThereAre(): void
    {
        $counts = [];
        foreach (['One', 'Two', 'Three'] as $name) {
            $this->save(['name' => $name, 'items' => [Documents::item(), Documents::item()], 'places' => ['home_top']]);
            $counts[] = $this->queriesOf(fn (): array => $this->service(SliderListInterface::class)->getAll());
        }

        self::assertSame([7, 7, 7], $counts);
    }

    public function testTheSlidersOfAPlaceComeInItsOrderAndCostTheSameQueriesHoweverManyThereAre(): void
    {
        $place = $this->service(PlaceSliders::class);
        $ids = [];
        $counts = [];
        foreach (['One', 'Two', 'Three'] as $name) {
            $last = $this->save(['name' => $name, 'items' => [Documents::item()], 'places' => ['home_top']]);
            $ids[] = $last->getId();
            $counts[] = $this->queriesOf(static fn (): array => $place->of('home_top'));
        }
        $this->resave($last, ['orders' => [
            ['place' => 'home_top', 'seen' => $ids, 'wanted' => [$ids[2], $ids[0], $ids[1]]],
        ]]);

        self::assertSame([8, 8, 8], $counts);
        self::assertSame(['Three', 'One', 'Two'], array_map(
            static fn (SliderInterface $slider): string => $slider->getName(),
            $place->of('home_top')
        ));
    }

    public function testWhatIsSaidForAStoreViewThatIsNotThereAnyMoreIsNotKept(): void
    {
        $gone = 60000;
        $slider = $this->save([
            'stores' => [1, $gone],
            'heading' => Documents::text('News', [1 => 'Our news', $gone => 'Nyheder']),
            'items' => [Documents::item(['title' => Documents::text('Bags', [$gone => 'Tasker'])])],
        ]);

        self::assertSame([1], $slider->getStoreIds());
        self::assertSame([1 => 'Our news'], $slider->getHeading()->getOwn());
        self::assertSame([], $slider->getItems()[0]->getTitle()->getOwn());
    }

    public function testACodeThatWasTakenAtTheSameMomentIsNotTakenTwice(): void
    {
        $this->save();
        $second = $this->service(SliderDocumentInterface::class)->read(Documents::slider())->beginning('home-hero');
        $change = $this->service(SliderPartsInterface::class)->change('Petro', new \DateTimeImmutable('2026-11-26'));

        $this->expectException(CodeTakenException::class);

        $this->service(SliderStoreInterface::class)->put($second, $change);
    }

    /**
     * Get a slider that says something in every member
     *
     * @param int $second a store view beside the first one
     * @return array<string,mixed>
     */
    private function everything(int $second): array
    {
        return [
            'name' => 'Forår — “Hjem” 💡',
            'on' => true,
            'from' => '2026-11-26',
            'until' => '2026-12-24',
            'stores' => [1, $second],
            'groups' => [0, 1],
            'heading' => Documents::text('Now', [1 => 'Right now', $second => 'Nu']),
            'label' => Documents::text('News', [$second => 'Nyheder']),
            'source' => 'custom',
            'sources' => [
                [
                    'code' => 'a_source_that_is_gone',
                    'settings' => ['z' => (object) [], 'a' => [], 'share' => 0.5, 'instance' => ['argument' => 'x']],
                    'mapping' => [
                        'fields' => [['field' => 'title', 'from' => 'name', 'text' => null]],
                        'own' => [['field' => 'limited', 'from' => null, 'text' => 'Yes']],
                    ],
                ],
                ['code' => 'custom', 'settings' => (object) [], 'mapping' => null],
            ],
            'type' => 'slideshow',
            'types' => [
                ['code' => 'slideshow', 'settings' => ['loop' => true]],
                ['code' => 'grid', 'settings' => ['views' => ['phone' => 1.5], 'columns' => 4]],
                ['code' => 'a_type_that_is_gone', 'settings' => ['words' => 'Så “er” det 💡']],
            ],
            'fields' => [
                ['key' => 'story', 'name' => 'Story', 'kind' => 'long'],
                ['key' => 'limited', 'name' => 'Limited edition', 'kind' => 'switch'],
                ['key' => 'made_of', 'name' => 'Made of', 'kind' => 'tags'],
            ],
            'items' => [
                Documents::item([
                    'title' => Documents::text('Bags', [$second => 'Tasker']),
                    'text' => Documents::text('<b>New</b>', [$second => '<b>Nyt</b>']),
                    'badge' => Documents::text('-20%', [1 => '', $second => '-25%']),
                    'button' => Documents::text('See them', [$second => 'Se dem']),
                    'link' => ['kind' => 'address', 'target' => '/bags'],
                    'new_tab' => true,
                    'tags' => ['bags', 'autumn'],
                    'picture' => Documents::picture('wysiwyg/bags.jpg', [
                        'point' => ['x' => 0, 'y' => 100],
                        'shows' => 'Three bags',
                        'tablet' => 'wysiwyg/bags-t.jpg',
                        'phone' => 'wysiwyg/bags-p.jpg',
                    ]),
                    'pictures' => ['wysiwyg/more.jpg'],
                    'video' => ['address' => 'wysiwyg/loop.mp4', 'plays' => 'itself', 'still' => 'wysiwyg/still.jpg'],
                    'look' => ['position' => 'top-left', 'colour' => 'light', 'shade' => 'gradient', 'strength' => 80],
                    'from' => '2026-11-26',
                    'until' => '2026-11-27',
                    'values' => [
                        ['key' => 'story', 'value' => '<p>Long</p>'],
                        ['key' => 'limited', 'value' => false],
                        ['key' => 'made_of', 'value' => ['wool', 'silk']],
                    ],
                ]),
                Documents::item(['shown' => false]),
            ],
            'places' => ['category_top', 'home_top'],
            'css_class' => 'wide dark',
            'css' => '.wide { color: red }',
        ];
    }

    /**
     * Get what a document says, without the ids, the revision and the code the shop gives
     *
     * @param array<string,mixed> $said
     * @return array<string,string> each member as JSON, so an object is told from a list and the order counts
     */
    private function words(array $said): array
    {
        $document = json_decode(Documents::slider($said), false, 512, JSON_THROW_ON_ERROR);
        self::assertInstanceOf(\stdClass::class, $document);
        self::assertIsArray($document->items);
        foreach ($document->items as $item) {
            self::assertInstanceOf(\stdClass::class, $item);
            unset($item->id);
        }
        unset($document->id, $document->revision, $document->code);

        $words = [];
        foreach (get_object_vars($document) as $member => $value) {
            $words[(string) $member] = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        }

        return $words;
    }

    /**
     * Count the queries of a piece of work
     *
     * @param \Closure(): mixed $work
     * @return int
     */
    private function queriesOf(\Closure $work): int
    {
        $connection = $this->service(ResourceConnection::class)->getConnection();
        self::assertInstanceOf(\Zend_Db_Adapter_Abstract::class, $connection);
        $profiler = $connection->getProfiler();
        $wasEnabled = $profiler->getEnabled();
        $profiler->clear();
        $profiler->setEnabled(true);
        $work();
        $count = $profiler->getTotalNumQueries();
        $profiler->setEnabled($wasEnabled);

        return $count;
    }

    /**
     * Get the ids of the items of a slider
     *
     * @param SliderInterface $slider
     * @return list<int>
     */
    private function itemIds(SliderInterface $slider): array
    {
        $ids = [];
        foreach ($slider->getItems() as $item) {
            $ids[] = $item->getId();
        }

        return $ids;
    }

    /**
     * Count what the shop keeps of a slider beside its own row
     *
     * @param SliderInterface $slider
     * @return array<string,int> by the end of the table's name
     */
    private function rowsOf(SliderInterface $slider): array
    {
        $resource = $this->service(ResourceConnection::class);
        $connection = $resource->getConnection();
        $counts = [];
        foreach (self::TABLES as $end) {
            $table = $resource->getTableName('hryvinskyi_content_slider' . $end);
            $select = $connection->select()->from($table, 'COUNT(*)');
            $select = $end === '_item_text'
                ? $select->where('item_id IN (?)', $this->itemIds($slider))
                : $select->where('slider_id = ?', $slider->getId());
            $count = $connection->fetchOne($select);
            $counts[$end] = is_numeric($count) ? (int) $count : -1;
        }

        return $counts;
    }
}
