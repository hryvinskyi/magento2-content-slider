<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckAction;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckResultInterfaceFactory;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * Creates results with the generated factory
 */
class CheckResultFactoryAdapter implements CheckResultFactoryInterface
{
    /**
     * @param CheckResultInterfaceFactory $results
     */
    public function __construct(private readonly CheckResultInterfaceFactory $results)
    {
    }

    /**
     * @inheritDoc
     */
    public function result(
        string $code,
        CheckTone $tone,
        string $title,
        string $text,
        string $field = '',
        ?int $itemNumber = null,
        ?CheckAction $action = null,
        string $actionLabel = ''
    ): CheckResultInterface {
        return $this->results->create([
            'code' => $code,
            'tone' => $tone,
            'title' => $title,
            'text' => $text,
            'field' => $field,
            'actionLabel' => $actionLabel,
            'itemNumber' => $itemNumber,
            'action' => $action,
        ]);
    }
}
