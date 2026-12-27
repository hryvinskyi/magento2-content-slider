<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Showing;

use Hryvinskyi\ContentSliderApi\Api\VisitorsInterface;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Pairs the store views of the shop with its customer groups, visitors who are not logged in among them
 *
 * A store view that is closed counts too: its sliders are prepared before it opens.
 */
class ShopVisitors implements VisitorsInterface
{
    /**
     * @param StoreManagerInterface $stores
     * @param GroupRepositoryInterface $groups
     * @param SearchCriteriaBuilder $criteria
     */
    public function __construct(
        private readonly StoreManagerInterface $stores,
        private readonly GroupRepositoryInterface $groups,
        private readonly SearchCriteriaBuilder $criteria
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        $groups = $this->groups->getList($this->criteria->create())->getItems();
        $visitors = [];
        foreach ($this->stores->getStores() as $store) {
            foreach ($groups as $group) {
                $visitors[] = ['store' => (int) $store->getId(), 'group' => (int) $group->getId()];
            }
        }

        return $visitors;
    }
}
