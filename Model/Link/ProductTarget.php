<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\LinkedTargetFactoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A product; a visitor can open it when it is switched on, has a page of its own, and is sold on the website
 *
 * One that is out of stock still has its page.
 *
 * @extends ThingTarget<Product>
 */
class ProductTarget extends ThingTarget
{
    /**
     * @param LinkedTargetFactoryInterface $targets
     * @param ShopAddressInterface $shop
     * @param CollectionFactory $products
     * @param ProductResource $resource
     * @param Visibility $visibility
     * @param StoreManagerInterface $stores
     * @param CatalogPaths $paths
     */
    public function __construct(
        LinkedTargetFactoryInterface $targets,
        ShopAddressInterface $shop,
        private readonly CollectionFactory $products,
        private readonly ProductResource $resource,
        private readonly Visibility $visibility,
        private readonly StoreManagerInterface $stores,
        private readonly CatalogPaths $paths
    ) {
        parent::__construct($targets, $shop);
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'product';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Product');
    }

    /**
     * @inheritDoc
     */
    public function getLostSentence(LinkState $state, string $item): string
    {
        return $state === LinkState::Hidden
            ? (string) __('“%1” leads to a product that is not shown in this store view.', $item)
            : (string) __('“%1” leads to a product that is not there any more.', $item);
    }

    /**
     * @inheritDoc
     */
    protected function getNames(array $things): array
    {
        return array_map(static fn (Product $product): string => (string) $product->getName(), $things);
    }

    /**
     * @inheritDoc
     */
    protected function getPaths(array $things, int $storeId): array
    {
        $websiteId = (int) $this->stores->getStore($storeId)->getWebsiteId();
        $withPage = $this->visibility->getVisibleInSiteIds();
        $open = [];
        $here = $this->getSold(array_keys($things), $websiteId);
        foreach ($things as $id => $product) {
            if (in_array($id, $here, true)
                && (int) $product->getStatus() === Status::STATUS_ENABLED
                && in_array((int) $product->getVisibility(), $withPage, true)
            ) {
                $open[] = $id;
            }
        }

        return $this->paths->of(CatalogPaths::PRODUCT, $open, $storeId);
    }

    /**
     * @inheritDoc
     */
    protected function getTag(int $id): string
    {
        return Product::CACHE_TAG . '_' . $id;
    }

    /**
     * Get those of the products that are sold on a website
     *
     * @param list<int> $ids
     * @param int $websiteId
     * @return list<int>
     */
    private function getSold(array $ids, int $websiteId): array
    {
        $websites = $this->resource->getWebsiteIdsByProductIds($ids);

        return array_values(array_filter(
            $ids,
            static fn (int $id): bool => in_array((string) $websiteId, (array) ($websites[$id] ?? []))
        ));
    }

    /**
     * @inheritDoc
     */
    protected function load(array $ids, int $storeId): array
    {
        $found = $this->products->create();
        $found->setFlag('has_stock_status_filter', true);
        $found->setStoreId($storeId);
        $found->addAttributeToSelect(['name', 'status', 'visibility']);
        $found->addIdFilter($ids);
        $products = [];
        foreach ($found->getItems() as $product) {
            if ($product instanceof Product) {
                $products[(int) $product->getId()] = $product;
            }
        }

        return $products;
    }
}
