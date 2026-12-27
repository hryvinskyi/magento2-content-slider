<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\OwnFieldKind;

/**
 * A field a person added
 */
class OwnField implements OwnFieldInterface
{
    /**
     * @param string $key
     * @param string $name
     * @param OwnFieldKind $kind
     */
    public function __construct(
        private readonly string $key,
        private readonly string $name,
        private readonly OwnFieldKind $kind
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getKind(): OwnFieldKind
    {
        return $this->kind;
    }
}
