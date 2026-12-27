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
use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page\CollectionFactory;
use Magento\Store\Model\Store;

/**
 * A CMS page; a visitor can open it when it is switched on and belongs to the store view or to all of them
 *
 * @extends ThingTarget<Page>
 */
class PageTarget extends ThingTarget
{
    /**
     * @param LinkedTargetFactoryInterface $targets
     * @param ShopAddressInterface $shop
     * @param CollectionFactory $pages
     */
    public function __construct(
        LinkedTargetFactoryInterface $targets,
        ShopAddressInterface $shop,
        private readonly CollectionFactory $pages
    ) {
        parent::__construct($targets, $shop);
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return 'cms_page';
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string) __('CMS page');
    }

    /**
     * @inheritDoc
     */
    public function getLostSentence(LinkState $state, string $item): string
    {
        return $state === LinkState::Hidden
            ? (string) __('“%1” leads to a page that is not shown in this store view.', $item)
            : (string) __('“%1” leads to a page that is not there any more.', $item);
    }

    /**
     * @inheritDoc
     */
    protected function getNames(array $things): array
    {
        return array_map(static fn (Page $page): string => (string) $page->getTitle(), $things);
    }

    /**
     * @inheritDoc
     */
    protected function getPaths(array $things, int $storeId): array
    {
        $paths = [];
        foreach ($things as $id => $page) {
            $storeIds = (array) $page->getData('store_id');
            $isHere = in_array((string) Store::DEFAULT_STORE_ID, $storeIds) || in_array((string) $storeId, $storeIds);
            if ($isHere && $page->isActive()) {
                $paths[$id] = (string) $page->getIdentifier();
            }
        }

        return $paths;
    }

    /**
     * @inheritDoc
     */
    protected function getTag(int $id): string
    {
        return Page::CACHE_TAG . '_' . $id;
    }

    /**
     * @inheritDoc
     */
    protected function load(array $ids, int $storeId): array
    {
        $found = $this->pages->create();
        $found->addFieldToFilter('page_id', ['in' => $ids]);
        $pages = [];
        foreach ($found->getItems() as $page) {
            if ($page instanceof Page) {
                $pages[(int) $page->getId()] = $page;
            }
        }

        return $pages;
    }
}
