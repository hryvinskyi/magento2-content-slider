<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Source;

use Hryvinskyi\ContentProvider\Api\Data\ItemListInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SourceAnswerInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SourceAnswerInterfaceFactory;

/**
 * Creates answers through the factory Magento generates
 */
class SourceAnswerFactoryAdapter implements SourceAnswerFactoryInterface
{
    /**
     * @param SourceAnswerInterfaceFactory $answers
     */
    public function __construct(private readonly SourceAnswerInterfaceFactory $answers)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(array $items, ItemListInterface $found): SourceAnswerInterface
    {
        return $this->answers->create(['items' => $items, 'found' => $found]);
    }
}
