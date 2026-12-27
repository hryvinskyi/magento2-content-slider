<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterfaceFactory;

/**
 * Creates pages and blocks through the factory Magento generates
 */
class PageUseFactoryAdapter implements PageUseFactoryInterface
{
    /**
     * @param PageUseInterfaceFactory $uses
     */
    public function __construct(private readonly PageUseInterfaceFactory $uses)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(PageKind $kind, int $entityId, string $title): PageUseInterface
    {
        return $this->uses->create(['kind' => $kind, 'entityId' => $entityId, 'title' => $title]);
    }
}
