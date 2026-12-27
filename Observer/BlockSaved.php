<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Observer;

use Hryvinskyi\ContentSlider\Model\Usage\UseFollower;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Magento\Cms\Api\Data\BlockInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Has the sliders read that a saved block of the CMS names
 */
class BlockSaved implements ObserverInterface
{
    /**
     * @param UseFollower $follower
     */
    public function __construct(private readonly UseFollower $follower)
    {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $block = $observer->getEvent()->getData('object');
        if ($block instanceof BlockInterface) {
            $this->follower->saved(
                PageKind::Block,
                (int) $block->getId(),
                (string) $block->getTitle(),
                $block->getContent()
            );
        }
    }
}
