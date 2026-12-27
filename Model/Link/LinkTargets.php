<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\LinkTargetsInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Gives each link to the kind it names
 */
class LinkTargets implements LinkTargetsInterface
{
    /**
     * @param array<string,LinkTargetInterface> $kinds by the code
     */
    public function __construct(private readonly array $kinds = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function getKinds(): array
    {
        return $this->kinds;
    }

    /**
     * @inheritDoc
     */
    public function getKind(string $code): LinkTargetInterface
    {
        return $this->kinds[$code] ?? throw new NoSuchEntityException(__('There is no kind of link “%1”.', $code));
    }

    /**
     * @inheritDoc
     */
    public function read(array $links, int $storeId): array
    {
        $asked = [];
        foreach ($links as $key => $link) {
            if (isset($this->kinds[$link->getKind()]) && !$link->isEmpty()) {
                $asked[$link->getKind()][$key] = $link->getTarget();
            }
        }

        $read = [];
        foreach ($asked as $kind => $targets) {
            $each = array_values(array_unique($targets));
            $found = $this->kinds[$kind]->read($each, $storeId);
            foreach ($targets as $key => $target) {
                $read[$key] = $found[(int) array_search($target, $each, true)];
            }
        }

        return $read;
    }

    /**
     * @inheritDoc
     */
    public function readAddress(string $address, int $storeId): LinkedTargetInterface
    {
        return $this->getKind(ItemLinkInterface::KIND_ADDRESS)->read([$address], $storeId)[0];
    }
}
