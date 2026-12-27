<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Integration\Model;

use Hryvinskyi\ContentSlider\Test\Integration\SliderTestCase;
use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetsInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * Where links to things of the shop lead in a store view
 */
#[DbIsolation(true)]
class LinkTargetsTest extends SliderTestCase
{
    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'slider-bags'], as: 'bags'),
        DataFixture(ProductFixture::class, ['name' => 'Weekender', 'url_key' => 'slider-weekender'], as: 'weekender'),
        DataFixture(PageFixture::class, ['title' => 'Care guide', 'identifier' => 'slider-care'], as: 'care')
    ]
    public function testEachKindGivesTheNameAndTheAddressOfItsTargets(): void
    {
        self::assertSame([
            'category' => 'open Bags: {shop}slider-bags.html',
            'product' => 'open Weekender: {shop}slider-weekender.html',
            'cms_page' => 'open Care guide: {shop}slider-care',
            'address' => 'open slider-sale.html: {shop}slider-sale.html',
        ], $this->read([
            'category' => $this->id('bags'),
            'product' => $this->id('weekender'),
            'cms_page' => $this->id('care'),
            'address' => 'slider-sale.html',
        ], 1));
    }

    /**
     * @return void
     */
    #[
        AppIsolation(true),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'slider-bags'], as: 'bags'),
        DataFixture(ProductFixture::class, ['name' => 'Weekender', 'url_key' => 'slider-weekender'], as: 'weekender'),
        DataFixture(PageFixture::class, ['title' => 'Care', 'identifier' => 'slider-care'], as: 'care')
    ]
    public function testAnotherStoreViewHasItsOwnAddressesAndPages(): void
    {
        $storeId = $this->secondStoreView();
        $this->service(StoreManagerInterface::class)->reinitStores();
        $resource = $this->service(ResourceConnection::class);
        $resource->getConnection()->update(
            $resource->getTableName('cms_page_store'),
            ['store_id' => 1],
            ['page_id = ?' => $this->id('care')]
        );
        self::assertSame(
            ['product' => 'open Weekender: {shop}catalog/product/view/id/' . $this->id('weekender')],
            $this->read(['product' => $this->id('weekender')], $storeId),
            'without words of its own'
        );
        $this->rewrite('category', $this->id('bags'), $storeId, 'slider-tasker.html');
        $this->rewrite('product', $this->id('weekender'), $storeId, 'slider-weekendtaske.html');

        self::assertSame([
            'category' => 'open Bags: {shop}slider-tasker.html',
            'product' => 'open Weekender: {shop}slider-weekendtaske.html',
            'cms_page' => 'hidden Care: ',
        ], $this->read([
            'category' => $this->id('bags'),
            'product' => $this->id('weekender'),
            'cms_page' => $this->id('care'),
        ], $storeId));
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'is_active' => false], as: 'off_category'),
        DataFixture(CategoryFixture::class, ['name' => 'Parent'], as: 'parent'),
        DataFixture(CategoryFixture::class, ['name' => 'Child', 'parent_id' => '$parent.id$'], as: 'child'),
        DataFixture(CategoryFixture::class, ['name' => 'Other shop', 'parent_id' => 1], as: 'other_tree'),
        DataFixture(ProductFixture::class, ['name' => 'Off', 'status' => Status::STATUS_DISABLED], as: 'off_product'),
        DataFixture(
            ProductFixture::class,
            ['name' => 'Part', 'visibility' => Visibility::VISIBILITY_NOT_VISIBLE],
            as: 'part'
        ),
        DataFixture(ProductFixture::class, ['name' => 'Elsewhere', 'website_ids' => []], as: 'elsewhere'),
        DataFixture(PageFixture::class, ['title' => 'Old', 'active' => false], as: 'off_page')
    ]
    public function testWhatIsHiddenAndWhatIsGoneAreToldApart(): void
    {
        $categories = $this->service(CategoryRepositoryInterface::class);
        $parent = $categories->get((int) $this->id('parent'));
        $parent->setIsActive(false);
        $categories->save($parent);

        $links = [
            'category' => ['off_category', 'child', 'other_tree'],
            'product' => ['off_product', 'part', 'elsewhere'],
            'cms_page' => ['off_page'],
        ];
        $names = ['off_category' => 'Bags', 'child' => 'Child', 'off_product' => 'Off', 'part' => 'Part'];
        $names += ['elsewhere' => 'Elsewhere', 'off_page' => 'Old', 'other_tree' => 'Other shop'];
        foreach ($links as $kind => $things) {
            foreach ($things as $thing) {
                self::assertSame(
                    [$kind => 'hidden ' . $names[$thing] . ': '],
                    $this->read([$kind => $this->id($thing)], 1),
                    $thing
                );
            }
            self::assertSame([$kind => 'gone : '], $this->read([$kind => '999999'], 1), $kind);
        }
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Bags'], as: 'on_category'),
        DataFixture(CategoryFixture::class, ['name' => 'Belts', 'is_active' => false], as: 'off_category'),
        DataFixture(ProductFixture::class, ['name' => 'On'], as: 'on_product'),
        DataFixture(ProductFixture::class, ['name' => 'Off', 'status' => Status::STATUS_DISABLED], as: 'off_product'),
        DataFixture(PageFixture::class, ['title' => 'New'], as: 'on_page'),
        DataFixture(PageFixture::class, ['title' => 'Old', 'active' => false], as: 'off_page')
    ]
    public function testAPageIsToldOfAChangeOfWhatWasAskedForInEveryState(): void
    {
        $kinds = [
            'category' => ['cat_c_', 'on_category', 'off_category'],
            'product' => ['cat_p_', 'on_product', 'off_product'],
            'cms_page' => ['cms_p_', 'on_page', 'off_page'],
        ];
        $expected = [];
        $told = [];
        foreach ($kinds as $kind => [$tag, $on, $off]) {
            $asked = ['open' => $this->id($on), 'hidden' => $this->id($off), 'gone' => '999999'];
            $read = $this->service(LinkTargetsInterface::class)->read(
                array_map(fn (string $target): ItemLinkInterface => $this->link($kind, $target), $asked),
                1
            );
            foreach ($asked as $state => $id) {
                $expected[$kind . ' ' . $state] = [$tag . $id];
                $told[$kind . ' ' . $read[$state]->getState()->value] = $read[$state]->getCacheTags();
            }
        }

        self::assertSame($expected, $told);
        $words = $this->service(LinkTargetsInterface::class)->read([$this->link('category', 'bags')], 1);
        self::assertSame([], $words[0]->getCacheTags(), 'a target that is no number');
    }

    /**
     * @return void
     */
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Top'], as: 'top'),
        DataFixture(CategoryFixture::class, ['name' => 'Parent', 'parent_id' => '$top.id$'], as: 'parent'),
        DataFixture(CategoryFixture::class, ['name' => 'Child', 'parent_id' => '$parent.id$'], as: 'child')
    ]
    public function testAPageIsToldOfAChangeOfEveryCategoryAboveTheOneItLinksTo(): void
    {
        $tags = array_map(fn (string $alias): string => 'cat_c_' . $this->id($alias), ['child', 'parent', 'top']);
        sort($tags);
        $child = ['child' => $this->link('category', $this->id('child'))];
        $targets = $this->service(LinkTargetsInterface::class);
        $categories = $this->service(CategoryRepositoryInterface::class);
        $told = [];
        foreach ([true, false] as $isOn) {
            $parent = $categories->get((int) $this->id('parent'));
            $parent->setIsActive($isOn);
            $categories->save($parent);
            $read = $targets->read($child, 1)['child'];
            $found = $read->getCacheTags();
            sort($found);
            $told[] = [$read->getState()->value, $found];
        }

        self::assertSame([['open', $tags], ['hidden', $tags]], $told, 'The root of the store is not among them.');
    }

    /**
     * Read one link of each kind
     *
     * @param array<string,string> $targets by the kind
     * @param int $storeId
     * @return array<string,string> the state, the name and the address
     */
    private function read(array $targets, int $storeId): array
    {
        $links = [];
        foreach ($targets as $kind => $target) {
            $links[$kind] = $this->link($kind, $target);
        }
        $store = $this->service(StoreManagerInterface::class)->getStore($storeId);
        self::assertInstanceOf(Store::class, $store);
        $shop = $store->getBaseUrl();

        return array_map(static fn (LinkedTargetInterface $read): string => sprintf(
            '%s %s: %s',
            $read->getState()->value,
            $read->getName(),
            str_replace($shop, '{shop}', $read->getAddress())
        ), $this->service(LinkTargetsInterface::class)->read($links, $storeId));
    }

    /**
     * Get a link
     *
     * @param string $kind
     * @param string $target
     * @return ItemLinkInterface
     */
    private function link(string $kind, string $target): ItemLinkInterface
    {
        $link = $this->createStub(ItemLinkInterface::class);
        $link->method('getKind')->willReturn($kind);
        $link->method('getTarget')->willReturn($target);

        return $link;
    }

    /**
     * Get the id of a thing the test made
     *
     * @param string $alias
     * @return string
     */
    private function id(string $alias): string
    {
        $thing = DataFixtureStorageManager::getStorage()->get($alias);
        self::assertInstanceOf(AbstractModel::class, $thing);
        $id = $thing->getId();
        self::assertIsScalar($id);

        return (string) $id;
    }

    /**
     * Give a thing an address of its own in a store view, as a save of it there does
     *
     * @param string $type
     * @param string $id
     * @param int $storeId
     * @param string $path
     * @return void
     */
    private function rewrite(string $type, string $id, int $storeId, string $path): void
    {
        $resource = $this->service(ResourceConnection::class);
        $resource->getConnection()->insertOnDuplicate($resource->getTableName('url_rewrite'), [
            'entity_type' => $type,
            'entity_id' => $id,
            'request_path' => $path,
            'target_path' => sprintf('catalog/%s/view/id/%s', $type, $id),
            'redirect_type' => 0,
            'store_id' => $storeId,
            'is_autogenerated' => 1,
        ]);
    }
}
