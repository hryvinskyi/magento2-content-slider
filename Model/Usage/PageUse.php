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

/**
 * A page or a block, by its title
 */
class PageUse implements PageUseInterface
{
    /**
     * @param PageKind $kind
     * @param int $entityId
     * @param string $title
     */
    public function __construct(
        private readonly PageKind $kind,
        private readonly int $entityId,
        private readonly string $title
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKind(): PageKind
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getEntityId(): int
    {
        return $this->entityId;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }
}
