<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Model\Source;

use Hryvinskyi\ContentProvider\Api\Data\SourceQueryInterface;
use Hryvinskyi\ContentProvider\Model\Mapping\FieldValues;
use Hryvinskyi\ContentProvider\Model\Mapping\ItemMapper;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainContent;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainMappedItems;
use Hryvinskyi\ContentProvider\Test\Unit\Fake\PlainQueries;
use Hryvinskyi\ContentSlider\Model\Source\SliderSource;
use Hryvinskyi\ContentSlider\Test\Unit\Double\AskedSource;
use Hryvinskyi\ContentSlider\Test\Unit\Double\PlainSourceAnswers;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\ShopSources;
use Hryvinskyi\ContentSlider\Test\Unit\Fake\Workshop;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\UiFormElements\Test\Unit\Fake\ShippedReader;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * What the source of a slider is asked, and what comes back
 */
class SliderSourceTest extends TestCase
{
    private const DAY = '2026-11-26';

    public function testAVisitorAsksForThemselvesAndForNoFieldTheSliderDoesNotShow(): void
    {
        $source = new AskedSource();
        $page = PlainContent::factory()->reference('category', '14');

        $answer = $this->sources($source)->ask($this->slider('found'), 2, 3, self::DAY, $page);

        $query = $source->query;
        self::assertInstanceOf(SourceQueryInterface::class, $query);
        self::assertSame(
            [['folder' => 'autumn', 'tag' => 'new'], 2, 20, 3, self::DAY, $page, false, ['name']],
            [
                $query->getSettings()->getAll(),
                $query->getStoreId(),
                $query->getWebsiteId(),
                $query->getCustomerGroupId(),
                $query->getDay(),
                $query->getPage(),
                $query->isPreview(),
                $query->getFields(),
            ]
        );
        self::assertNotNull($answer);
        self::assertSame(
            ['Bag', 'Look inside'],
            [$answer->getItems()[0]->getTitle(), $answer->getItems()[0]->getText()]
        );
        self::assertSame('Bag', $answer->getFound()->getItems()[0]->getValue('name'));
    }

    public function testAPreviewAsksForEveryField(): void
    {
        $source = new AskedSource();

        $this->sources($source)->ask($this->slider('found'), 2, 0, self::DAY, isPreview: true);

        self::assertSame([true, []], [$source->query?->isPreview(), $source->query?->getFields()]);
    }

    public function testNobodyIsAskedForOwnItemsAndForASourceThatIsNotInstalled(): void
    {
        $sources = $this->sources(new AskedSource());

        self::assertSame([null, null], [
            $sources->ask($this->slider(SliderInterface::SOURCE_CUSTOM), 2, 0, self::DAY),
            $sources->ask($this->slider('gone'), 2, 0, self::DAY),
        ]);
    }

    /**
     * Get what asks the sources of a shop with one installed
     *
     * @param AskedSource $source the one with the code `found`
     * @return SliderSource
     */
    private function sources(AskedSource $source): SliderSource
    {
        $view = $this->createStub(StoreInterface::class);
        $view->method('getWebsiteId')->willReturn(20);
        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($view);

        return new SliderSource(
            new ShopSources(['found' => $source]),
            ShippedReader::create(),
            PlainQueries::factory(),
            new ItemMapper(new FieldValues(), PlainMappedItems::factory()),
            $stores,
            new PlainSourceAnswers()
        );
    }

    /**
     * Get a slider that shows the name of what is found, and the same text for each
     *
     * @param string $source
     * @return SliderInterface
     */
    private function slider(string $source): SliderInterface
    {
        return (new Workshop())->slider(['source' => $source, 'sources' => [[
            'code' => 'found',
            'settings' => ['folder' => 'autumn'],
            'mapping' => [
                'fields' => [
                    ['field' => 'title', 'from' => 'name', 'text' => null],
                    ['field' => 'text', 'from' => null, 'text' => 'Look inside'],
                ],
                'own' => [],
            ],
        ]]]);
    }
}
