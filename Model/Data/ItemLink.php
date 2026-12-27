<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemLinkInterface;

/**
 * A kind and a target
 */
class ItemLink implements ItemLinkInterface
{
    private const BEGINNINGS = ['', 'http://', 'https://', 'mailto:', 'tel:'];

    /**
     * @param string $kind
     * @param string $target
     */
    public function __construct(private readonly string $kind, private readonly string $target)
    {
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getTarget(): string
    {
        return $this->target;
    }

    /**
     * @inheritDoc
     */
    public function isEmpty(): bool
    {
        return in_array(strtolower(trim($this->target)), self::BEGINNINGS, true);
    }
}
