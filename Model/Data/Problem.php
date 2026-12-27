<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;

/**
 * One thing that is wrong, and where
 */
class Problem implements ProblemInterface
{
    /**
     * @param string $code
     * @param string $field
     * @param string $sentence
     * @param int|null $itemNumber
     * @param int $storeId
     */
    public function __construct(
        private readonly string $code,
        private readonly string $field,
        private readonly string $sentence,
        private readonly ?int $itemNumber = null,
        private readonly int $storeId = 0
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getField(): string
    {
        return $this->field;
    }

    /**
     * @inheritDoc
     */
    public function getItemNumber(): ?int
    {
        return $this->itemNumber;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getSentence(): string
    {
        return $this->sentence;
    }
}
