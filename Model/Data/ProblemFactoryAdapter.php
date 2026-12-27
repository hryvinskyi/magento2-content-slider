<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;

/**
 * Creates problems through the factory Magento generates
 */
class ProblemFactoryAdapter implements ProblemFactoryInterface
{
    /**
     * @param ProblemInterfaceFactory $problems
     */
    public function __construct(private readonly ProblemInterfaceFactory $problems)
    {
    }

    /**
     * @inheritDoc
     */
    public function problem(
        string $code,
        string $field,
        string $sentence,
        ?int $itemNumber = null,
        int $storeId = 0
    ): ProblemInterface {
        return $this->problems->create([
            'code' => $code,
            'field' => $field,
            'sentence' => $sentence,
            'itemNumber' => $itemNumber,
            'storeId' => $storeId,
        ]);
    }
}
