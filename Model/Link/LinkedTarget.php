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

/**
 * What a kind of link found
 */
class LinkedTarget implements LinkedTargetInterface
{
    /**
     * @param LinkState $state
     * @param string $address
     * @param string $name
     * @param list<string> $cacheTags
     */
    public function __construct(
        private readonly LinkState $state,
        private readonly string $address,
        private readonly string $name,
        private readonly array $cacheTags = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getState(): LinkState
    {
        return $this->state;
    }

    /**
     * @inheritDoc
     */
    public function getAddress(): string
    {
        return $this->state === LinkState::Open ? $this->address : '';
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
    public function getCacheTags(): array
    {
        return $this->cacheTags;
    }
}
