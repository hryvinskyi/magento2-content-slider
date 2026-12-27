<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSlider\Model\Engine\AddedFiles;
use Hryvinskyi\ContentSlider\Model\Engine\FileWeightInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckInterface;
use Hryvinskyi\ContentSliderApi\Api\CheckResultFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\CheckTone;

/**
 * How much the chosen engine adds to a page
 */
class EngineWeightCheck implements CheckInterface
{
    private const KILOBYTE = 1024;

    /**
     * @param AddedFiles $added
     * @param FileWeightInterface $weights
     * @param CheckResultFactoryInterface $results
     */
    public function __construct(
        private readonly AddedFiles $added,
        private readonly FileWeightInterface $weights,
        private readonly CheckResultFactoryInterface $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function check(CheckSubjectInterface $subject): array
    {
        $files = $this->added->of($subject->getEngine());
        $bytes = $files === [] ? 0 : $this->weights->weigh($files);

        return $bytes === 0 ? [] : [$this->results->result(
            'engine_weight',
            CheckTone::Fine,
            (string) __(
                '%1 adds %2 KB',
                $subject->getEngine()->getLabel(),
                max(1, (int) round($bytes / self::KILOBYTE))
            ),
            (string) __('Only on pages with this slider.')
        )];
    }
}
