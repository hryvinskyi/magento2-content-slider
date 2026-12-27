<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\StoreTextInterface;

/**
 * A text with the versions store views have of their own
 */
class StoreText implements StoreTextInterface
{
    /**
     * @param string $shared
     * @param array<int,string> $own by the id of the store view
     */
    public function __construct(private string $shared, private array $own = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function getShared(): string
    {
        return $this->shared;
    }

    /**
     * @inheritDoc
     */
    public function getOwn(): array
    {
        return $this->own;
    }

    /**
     * @inheritDoc
     */
    public function forStore(int $storeId): string
    {
        return $this->own[$storeId] ?? $this->shared;
    }

    /**
     * @inheritDoc
     */
    public function map(\Closure $change): StoreTextInterface
    {
        $changed = clone $this;
        $changed->shared = $change($this->shared);
        $changed->own = array_map($change, $this->own);

        return $changed;
    }
}
