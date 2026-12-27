<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\KeptSourceInterface;

/**
 * Settings of a source with the mapping a person chose
 */
class KeptSource extends KeptSettings implements KeptSourceInterface
{
    /**
     * @param string $code
     * @param string $json
     * @param FieldMappingInterface|null $mapping
     */
    public function __construct(
        string $code,
        string $json,
        private readonly ?FieldMappingInterface $mapping = null
    ) {
        parent::__construct($code, $json);
    }

    /**
     * @inheritDoc
     */
    public function getMapping(): ?FieldMappingInterface
    {
        return $this->mapping;
    }
}
