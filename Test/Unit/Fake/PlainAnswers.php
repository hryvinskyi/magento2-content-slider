<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Fake;

use Hryvinskyi\ContentSlider\Model\Data\FolderUse;
use Hryvinskyi\ContentSlider\Model\Data\PictureUse;
use Hryvinskyi\ContentSlider\Model\Data\Problem;
use Hryvinskyi\ContentSlider\Model\Data\UseFactoryInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\FolderUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PictureUseInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\ProblemInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderInterface;
use Hryvinskyi\ContentSliderApi\Api\ProblemFactoryInterface;

/**
 * Creates problems and uses without the container
 */
class PlainAnswers implements ProblemFactoryInterface, UseFactoryInterface
{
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
        return new Problem($code, $field, $sentence, $itemNumber, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function picture(SliderInterface $slider, int $itemNumber, string $path): PictureUseInterface
    {
        return new PictureUse($slider->getId(), $slider->getName(), $itemNumber, $path);
    }

    /**
     * @inheritDoc
     */
    public function folder(SliderInterface $slider, string $folder, bool $isChosen): FolderUseInterface
    {
        return new FolderUse($slider->getId(), $slider->getName(), $folder, $isChosen);
    }
}
