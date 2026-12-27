<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\LinkedTargetFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetInterface;
use Magento\Framework\Model\AbstractModel;

/**
 * A thing of the shop that links name by its id
 *
 * @template T of AbstractModel
 */
abstract class ThingTarget implements LinkTargetInterface
{
    /**
     * @param LinkedTargetFactoryInterface $targets
     * @param ShopAddressInterface $shop
     */
    public function __construct(
        private readonly LinkedTargetFactoryInterface $targets,
        private readonly ShopAddressInterface $shop
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(array $targets, int $storeId): array
    {
        $ids = array_map(static fn (string $target): int => ctype_digit($target) ? (int) $target : 0, $targets);
        $asked = array_values(array_unique(array_filter($ids)));
        $things = $asked === [] ? [] : $this->load($asked, $storeId);
        $names = $this->getNames($things);
        $paths = $things === [] ? [] : $this->getPaths($things, $storeId);
        $above = $things === [] ? [] : $this->getAbove($things, $storeId);

        return array_map(
            fn (int $id): LinkedTargetInterface => $this->targets->target(
                match (true) {
                    isset($paths[$id]) => LinkState::Open,
                    isset($names[$id]) => LinkState::Hidden,
                    default => LinkState::Gone,
                },
                isset($paths[$id]) ? $this->shop->of($storeId) . $paths[$id] : '',
                $names[$id] ?? '',
                $id === 0 ? [] : array_map($this->getTag(...), [$id, ...($above[$id] ?? [])])
            ),
            $ids
        );
    }

    /**
     * Load the things that are there, whether a visitor can open them or not
     *
     * @param non-empty-list<int> $ids
     * @param int $storeId
     * @return array<int,T> by the id
     */
    abstract protected function load(array $ids, int $storeId): array;

    /**
     * Get the names of things
     *
     * @param array<int,T> $things by the id
     * @return array<int,string> under the same ids
     */
    abstract protected function getNames(array $things): array;

    /**
     * Get the paths of those a visitor of the store view can open
     *
     * @param non-empty-array<int,T> $things by the id
     * @param int $storeId
     * @return array<int,string> by the id, after the address of the store view
     */
    abstract protected function getPaths(array $things, int $storeId): array;

    /**
     * Get the tag that is cleaned when a thing changes
     *
     * @param int $id
     * @return string
     */
    abstract protected function getTag(int $id): string;

    /**
     * Get the other things of the kind that decide whether a visitor can open these
     *
     * @param non-empty-array<int,T> $things by the id
     * @param int $storeId
     * @return array<int,list<int>> the ids by the id of the thing; one that depends on itself alone may be absent
     */
    protected function getAbove(array $things, int $storeId): array
    {
        return [];
    }
}
