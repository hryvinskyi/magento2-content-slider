<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentProvider\Api\Data\SourceFieldInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;

/**
 * Tells what the source of a slider knows about its items, by the kinds of its fields
 */
trait FieldKinds
{
    /**
     * Whether the source has a field of a kind
     *
     * @param CheckSubjectInterface $subject
     * @param string $kind a constant of `SourceFieldInterface`
     * @return bool false without a source
     */
    private function hasField(CheckSubjectInterface $subject, string $kind): bool
    {
        return in_array($kind, array_map(
            static fn (SourceFieldInterface $field): string => $field->getKind(),
            $subject->getSource()?->getFields() ?? []
        ), true);
    }
}
