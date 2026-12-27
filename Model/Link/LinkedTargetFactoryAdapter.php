<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Link;

use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkedTargetInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\LinkState;
use Hryvinskyi\ContentSliderApi\Api\LinkedTargetFactoryInterface;

/**
 * Creates targets with the generated factory
 */
class LinkedTargetFactoryAdapter implements LinkedTargetFactoryInterface
{
    /**
     * @param LinkedTargetInterfaceFactory $targets
     */
    public function __construct(private readonly LinkedTargetInterfaceFactory $targets)
    {
    }

    /**
     * @inheritDoc
     */
    public function target(
        LinkState $state,
        string $address,
        string $name,
        array $cacheTags = []
    ): LinkedTargetInterface {
        return $this->targets->create([
            'state' => $state,
            'address' => $address,
            'name' => $name,
            'cacheTags' => $cacheTags,
        ]);
    }
}
