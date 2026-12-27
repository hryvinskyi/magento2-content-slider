<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Hryvinskyi\ContentProvider\Api\Data\TakenFromInterface;
use Hryvinskyi\ContentProvider\Api\FieldMappingFactoryInterface;
use Hryvinskyi\ContentProvider\Api\FieldMappingInterface;
use Hryvinskyi\ContentProvider\Model\Mapping\FieldMapping;
use Hryvinskyi\ContentProvider\Model\Mapping\TakenFrom;

/**
 * Creates mappings without the container
 */
class PlainMappings implements FieldMappingFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function mapping(array $fields, array $ownFields = []): FieldMappingInterface
    {
        return new FieldMapping($fields, array_keys($ownFields), array_values($ownFields));
    }

    /**
     * @inheritDoc
     */
    public function fromField(string $code): TakenFromInterface
    {
        return new TakenFrom($code);
    }

    /**
     * @inheritDoc
     */
    public function fixedText(string $text): TakenFromInterface
    {
        return new TakenFrom(null, $text);
    }

    /**
     * @inheritDoc
     */
    public function nothing(): TakenFromInterface
    {
        return new TakenFrom();
    }
}
