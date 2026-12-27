<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\Data\CheckAction;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * One thing a check said
 */
class CheckResult implements CheckResultInterface
{
    /**
     * @param string $code
     * @param CheckTone $tone
     * @param string $title
     * @param string $text
     * @param string $field
     * @param string $actionLabel
     * @param int|null $itemNumber
     * @param CheckAction|null $action
     */
    public function __construct(
        private readonly string $code,
        private readonly CheckTone $tone,
        private readonly string $title,
        private readonly string $text,
        private readonly string $field = '',
        private readonly string $actionLabel = '',
        private readonly ?int $itemNumber = null,
        private readonly ?CheckAction $action = null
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
    public function getTone(): CheckTone
    {
        return $this->tone;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getText(): string
    {
        return $this->text;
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
    public function getAction(): ?CheckAction
    {
        return $this->action;
    }

    /**
     * @inheritDoc
     */
    public function getActionLabel(): string
    {
        return $this->actionLabel;
    }
}
