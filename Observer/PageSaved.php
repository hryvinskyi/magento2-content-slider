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
use Magento\Cms\Api\Data\PageInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Has the sliders read that a saved page of the CMS names
 */
class PageSaved implements ObserverInterface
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
        $page = $observer->getEvent()->getData('object');
        if ($page instanceof PageInterface) {
            $this->follower->saved(
                PageKind::Page,
                (int) $page->getId(),
                (string) $page->getTitle(),
                $page->getContent()
            );
        }
    }
}
