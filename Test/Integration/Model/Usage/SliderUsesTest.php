<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model\Usage;

use Hryvinskyi\ContentSlider\Model\Usage\UseIndex;
use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderUsesInterface;
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Block;
use Magento\Cms\Model\Page;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Which pages and blocks of the CMS are told to name a slider
 */
#[
    DbIsolation(true),
    DataFixture(
        PageFixture::class,
        ['title' => 'Autumn', 'identifier' => 'slider-autumn', 'content' => '<p>{{content_slider id="home-hero"}}</p>'],
        as: 'page'
    )
]
class SliderUsesTest extends SliderTestCase
{
    public function testAPageThatNamesASliderByItsCodeAndABlockWithTheWidgetAreToldByTheirTitles(): void
    {
        $this->blockWithTheWidget();

        self::assertSame(['page Autumn', 'block Gift ideas'], $this->uses());
    }

    public function testAPageIsToldAsItIsNowAndADeletedBlockNotAtAll(): void
    {
        $block = $this->blockWithTheWidget();
        $page = $this->page();
        $page->setTitle('Winter');
        $this->service(PageRepositoryInterface::class)->save($page);
        $this->service(BlockRepositoryInterface::class)->delete($block);
        self::assertSame(['page Winter'], $this->uses());

        $page->setContent('<p>Nothing to see</p>');
        $this->service(PageRepositoryInterface::class)->save($page);
        self::assertSame([], $this->uses());
    }

    public function testAPageThatIsDeletedIsNotToldAnyMore(): void
    {
        $page = Bootstrap::getObjectManager()->create(Page::class);
        self::assertInstanceOf(Page::class, $page);
        $page->setTitle('Summer')->setIdentifier('slider-summer')->setContent('{{content_slider id="other"}}');
        $page->setData('stores', [0]);
        $this->service(PageRepositoryInterface::class)->save($page);
        self::assertSame(['page Summer'], $this->uses('other'));

        $this->service(PageRepositoryInterface::class)->delete($page);
        self::assertSame([], $this->uses('other'));
    }

    public function testWhatWasWrittenPastTheShopIsFoundAtNight(): void
    {
        $block = $this->blockWithTheWidget();
        $resource = $this->service(ResourceConnection::class);
        $connection = $resource->getConnection();
        $connection->update(
            $resource->getTableName('cms_page'),
            ['content' => '{{content_slider id="other"}}'],
            ['page_id = ?' => $this->page()->getId()]
        );
        $connection->delete($resource->getTableName('cms_block'), ['block_id = ?' => $block->getId()]);

        $this->service(UseIndex::class)->rebuild();

        self::assertSame([[], ['page Autumn']], [$this->uses(), $this->uses('other')]);
    }

    /**
     * Get what names a slider
     *
     * @param string $code
     * @return list<string> the kind and the title of each
     */
    private function uses(string $code = 'home-hero'): array
    {
        return array_map(
            static fn (PageUseInterface $use): string => $use->getKind()->value . ' ' . $use->getTitle(),
            $this->service(SliderUsesInterface::class)->ofSlider($code)
        );
    }

    /**
     * Get the page of the fixture
     *
     * @return Page
     */
    private function page(): Page
    {
        $page = DataFixtureStorageManager::getStorage()->get('page');

        return $page instanceof Page ? $page : throw new \LogicException('There is no page.');
    }

    /**
     * Save a block with a widget that is given the slider
     *
     * It is no fixture: one that a test deletes could not be undone after it.
     *
     * @return Block
     */
    private function blockWithTheWidget(): Block
    {
        $block = Bootstrap::getObjectManager()->create(Block::class);
        if (!$block instanceof Block) {
            throw new \LogicException('There is no block.');
        }
        $block->setTitle('Gift ideas');
        $block->setIdentifier('slider-gifts');
        $block->setContent('{{widget type="Vendor\Module\Block\Slider" content_slider="home-hero"}}');
        $block->setData('stores', [0]);
        $this->service(BlockRepositoryInterface::class)->save($block);

        return $block;
    }
}
