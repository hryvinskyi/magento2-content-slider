<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Overview;

use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentProvider\Api\Data\SourceQueryInterface;
use Hryvinskyi\ContentProvider\Api\SourceInterface;
use Hryvinskyi\ContentProvider\Model\Mapping\FieldValues;
use Hryvinskyi\ContentProvider\Model\Mapping\ItemMapper;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainMappedItems;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainQueries;
use Hryvinskyi\ContentSlider\Model\Overview\OwnItemsContent;
use Hryvinskyi\ContentSlider\Model\Overview\PlacedSliders;
use Hryvinskyi\ContentSlider\Model\Overview\SliderRows;
use Hryvinskyi\ContentSlider\Model\Overview\SourceContent;
use Hryvinskyi\ContentSlider\Model\Place\Place;
use Hryvinskyi\ContentSlider\Model\Place\PlacePool;
use Hryvinskyi\ContentSlider\Model\Showing\Fit;
use Hryvinskyi\ContentSlider\Model\Source\SliderSource;
use Hryvinskyi\ContentSlider\Test\Unit\Double\FoundItems;
use Hryvinskyi\ContentSlider\Test\Unit\Double\NamedInPages;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlacedShop;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainAnswerFactory;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainSourceAnswers;
use Hryvinskyi\ContentSlider\Test\Unit\Double\WrittenLog;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Documents;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\PlainParts;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemPictureInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PlacedInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderRowInterface;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\ShippedReader;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the list of sliders says of each
 */
class SliderRowsTest extends TestCase
{
    /**
     * @var PlacedShop
     */
    private PlacedShop $shop;

    /**
     * @var WrittenLog
     */
    private WrittenLog $log;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->shop = new PlacedShop();
        $this->log = new WrittenLog();
    }

    public function testOwnItemsAreCountedWithThoseThatWaitAndTheFirstTwoPicturesStandForThem(): void
    {
        $item = static fn (string $picture, ?string $from = null): array => Documents::item([
            'title' => Documents::text('Item'),
            'picture' => $picture === '' ? null : Documents::picture($picture, ['point' => ['x' => 20, 'y' => 70]]),
            'from' => $from,
        ]);
        $this->shop->add('Home hero', ['items' => [
            $item('', '2026-12-05'),
            $item('a.jpg', '2026-12-01'),
            $item('b.jpg'),
            $item('c.jpg', '2026-11-26'),
        ]]);

        $row = $this->rows()['Home hero'];

        self::assertSame(
            [4, ['2026-12-01', '2026-12-05'], ['a.jpg 20:70', 'b.jpg 20:70']],
            [$row->getItemCount(), $row->getWaitingDays(), $this->pictures($row)]
        );
    }

    public function testASourceIsAskedWhatItGivesNow(): void
    {
        $this->shop->workshop->sliders->save($this->shop->workshop->slider(['source' => 'found']), 'Olena');
        $source = new FoundItems(
            ['picture' => SourceFieldInterface::PICTURE],
            [['picture' => ''], ['picture' => 'bag.jpg'], ['picture' => 'hat.jpg'], ['picture' => 'cap.jpg']]
        );

        $row = $this->rows($source)['Home hero'];

        self::assertSame([4, ['bag.jpg 50:50', 'hat.jpg 50:50']], [$row->getItemCount(), $this->pictures($row)]);
    }

    public function testASourceThatFailsOrIsNotInstalledTakesNothingFromTheListButItsNumber(): void
    {
        foreach (['Broken' => 'found', 'Gone' => 'was_there'] as $name => $source) {
            $this->shop->workshop->sliders->save(
                $this->shop->workshop->slider(['name' => $name, 'source' => $source]),
                'Olena'
            );
        }
        $this->shop->add('Own');

        self::assertSame(['Broken' => null, 'Gone' => null, 'Own' => 0], array_map(
            static fn (SliderRowInterface $row): ?int => $row->getItemCount(),
            $this->rows($this->brokenSource())
        ));
        self::assertSame(['error'], $this->log->levels);
    }

    /**
     * @param array<string,mixed> $said
     * @param string $state with the day it speaks of
     * @param bool $isShown
     * @return void
     */
    #[DataProvider('states')]
    public function testASliderIsShownToVisitorsWhenItIsOnInItsDaysAndSomewhere(
        array $said,
        string $state,
        bool $isShown
    ): void {
        $this->shop->add('Slider', $said);

        $row = $this->rows(null, ['other' => ['Autumn']])['Slider'];

        self::assertSame(
            [$state, $isShown],
            [trim($row->getState()->value . ' ' . $row->getStateDay()), $row->isShownToVisitors()]
        );
    }

    /**
     * @return array<string,array{array<string,mixed>, string, bool}>
     */
    public static function states(): array
    {
        return [
            'in a place' => [[], 'shown', true],
            'nowhere' => [['places' => []], 'shown', false],
            'off' => [['on' => false], 'off', false],
            'before its days' => [['from' => '2026-12-01'], 'waits 2026-12-01', false],
            'after its days' => [['until' => '2026-11-25'], 'over 2026-11-26', false],
        ];
    }

    public function testASliderThatOnlyAPageNamesIsShownThere(): void
    {
        $this->shop->add('Home hero', ['places' => []]);

        $row = $this->rows(null, ['home-hero' => ['Autumn']])['Home hero'];

        self::assertSame([true, 'Autumn'], [$row->isShownToVisitors(), $row->getPages()[0]->getTitle()]);
    }

    public function testEachPlaceSaysWhoStandsBeforeAndAfterAndOneNobodyOffersIsStillTold(): void
    {
        $this->shop->add('One');
        $this->shop->add('Two', ['places' => ['home_top', 'old_theme_top']]);
        $this->shop->add('Three');

        self::assertSame(
            ['At the top: One, 2 of 3, Three', 'old_theme_top: -, 1 of 1, -'],
            array_map(static fn (PlacedInterface $placed): string => sprintf(
                '%s: %s, %d of %d, %s',
                $placed->getPlace()?->getPositionName() ?? $placed->getPlaceCode(),
                $placed->getPrevious()?->getName() ?? '-',
                $placed->getNumber(),
                $placed->getCount(),
                $placed->getNext()?->getName() ?? '-'
            ), $this->rows()['Two']->getPlaces())
        );
    }

    /**
     * Get the rows by the names of the sliders
     *
     * @param SourceInterface|null $source the source with the code `found`
     * @param array<string,list<string>> $pages the titles of pages by the code of the slider they name
     * @return array<string,SliderRowInterface>
     */
    private function rows(?SourceInterface $source = null, array $pages = []): array
    {
        $store = $this->shop->workshop->store;
        $answers = new PlainAnswerFactory();
        $view = $this->createStub(StoreInterface::class);
        $view->method('getId')->willReturn(1);
        $view->method('getWebsiteId')->willReturn(1);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($view);
        $stores->method('getDefaultStoreView')->willReturn($view);
        $sources = new ShopSources($source === null ? [] : ['found' => $source]);
        $rows = new SliderRows(
            $store,
            new PlacedSliders(
                $store,
                new PlacePool(['home_top' => new Place('home_top', 'Home page', 'At the top', 'home', 10)]),
                $answers
            ),
            new Fit(),
            new OwnItemsContent(),
            new SourceContent(
                new SliderSource(
                    $sources,
                    ShippedReader::create(),
                    PlainQueries::factory(),
                    new ItemMapper(new FieldValues(), PlainMappedItems::factory()),
                    $stores,
                    new PlainSourceAnswers()
                ),
                $stores,
                new PlainParts(),
                $this->log
            ),
            new NamedInPages($pages),
            $this->shop->days,
            $answers
        );
        $named = [];
        foreach ($rows->getAll() as $row) {
            $named[$row->getSlider()->getName()] = $row;
        }

        return $named;
    }

    /**
     * Write the pictures of a row
     *
     * @param SliderRowInterface $row
     * @return list<string>
     */
    private function pictures(SliderRowInterface $row): array
    {
        return array_map(static fn (ItemPictureInterface $picture): string => sprintf(
            '%s %d:%d',
            $picture->getPath(),
            $picture->getPointX(),
            $picture->getPointY()
        ), $row->getPictures());
    }

    /**
     * Get a source that cannot answer
     *
     * @return SourceInterface
     */
    private function brokenSource(): SourceInterface
    {
        return new class extends FoundItems {
            /**
             * @inheritDoc
             */
            public function getItems(SourceQueryInterface $query): ItemListInterface
            {
                throw new \RuntimeException('The search does not answer.');
            }
        };
    }
}
