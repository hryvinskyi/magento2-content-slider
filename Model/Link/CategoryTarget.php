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
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A category; a visitor can open it when it is in the tree of the store view, and it and all above it are switched on
 *
 * @extends ThingTarget<Category>
 */
class CategoryTarget extends ThingTarget
{
    /**
     * @param LinkedTargetFactoryInterface $targets
     * @param ShopAddressInterface $shop
     * @param CollectionFactory $categories
     * @param StoreManagerInterface $stores
     * @param CatalogPaths $paths
     */
    public function __construct(
        LinkedTargetFactoryInterface $targets,
        ShopAddressInterface $shop,
        private readonly CollectionFactory $categories,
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
        return 'category';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('Category');
    }

    /**
     * @inheritDoc
     */
    public function getLostSentence(LinkState $state, string $item): string
    {
        return $state === LinkState::Hidden
            ? (string) __('“%1” leads to a category that is not shown in this store view.', $item)
            : (string) __('“%1” leads to a category that is not there any more.', $item);
    }

    /**
     * @inheritDoc
     */
    protected function getNames(array $things): array
    {
        return array_map(static fn (Category $category): string => (string) $category->getName(), $things);
    }

    /**
     * @inheritDoc
     */
    protected function getPaths(array $things, int $storeId): array
    {
        $steps = $this->getSteps($things, $storeId);
        $asked = array_values(array_unique(array_merge([], ...array_values($steps))));
        $all = $asked === [] ? [] : $this->load($asked, $storeId);
        $open = [];
        foreach ($steps as $id => $below) {
            $off = array_filter(
                $below,
                static fn (int $step): bool => !isset($all[$step]) || !$all[$step]->getData('is_active')
            );
            if ($below !== [] && $off === []) {
                $open[] = $id;
            }
        }

        return $this->paths->of(CatalogPaths::CATEGORY, $open, $storeId);
    }

    /**
     * @inheritDoc
     */
    protected function getTag(int $id): string
    {
        return Category::CACHE_TAG . '_' . $id;
    }

    /**
     * @inheritDoc
     */
    protected function getAbove(array $things, int $storeId): array
    {
        return array_map(
            static fn (array $steps): array => array_slice($steps, 0, -1),
            $this->getSteps($things, $storeId)
        );
    }

    /**
     * @inheritDoc
     */
    protected function load(array $ids, int $storeId): array
    {
        $found = $this->categories->create();
        $found->setStoreId($storeId);
        $found->addAttributeToSelect(['name', 'is_active']);
        $found->addFieldToFilter('entity_id', ['in' => $ids]);
        $categories = [];
        foreach ($found->getItems() as $category) {
            if ($category instanceof Category) {
                $id = $category->getId();
                $categories[is_numeric($id) ? (int) $id : 0] = $category;
            }
        }

        return $categories;
    }

    /**
     * Get the ids from below the root of the store view down to each category
     *
     * @param array<int,Category> $categories by the id
     * @param int $storeId
     * @return array<int,list<int>> under the same ids; none for a category that is not below the root
     */
    private function getSteps(array $categories, int $storeId): array
    {
        $root = $this->getRoot($storeId);

        return array_map(static function (Category $category) use ($root): array {
            $path = array_map(static fn (string $id): int => (int) $id, explode('/', (string) $category->getPath()));
            $start = array_search($root, $path, true);

            return $start === false ? [] : array_slice($path, $start + 1);
        }, $categories);
    }

    /**
     * Get the category all those of a store view stand in
     *
     * @param int $storeId
     * @return int
     */
    private function getRoot(int $storeId): int
    {
        $group = (string) $this->stores->getStore($storeId)->getStoreGroupId();

        return (int) $this->stores->getGroup($group)->getRootCategoryId();
    }
}
