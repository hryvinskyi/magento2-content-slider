<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentSlider\Model\Source\SourceAnswer;
use Hryvinskyi\ContentSlider\Model\Source\SourceAnswerFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SourceAnswerInterface;

/**
 * Creates the answers of sources without the container
 */
class PlainSourceAnswers implements SourceAnswerFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(array $items, ItemListInterface $found): SourceAnswerInterface
    {
        return new SourceAnswer($items, $found);
    }
}
