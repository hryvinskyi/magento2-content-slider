<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\PictureFactsInterface;

/**
 * Stands in while no module measures pictures: nothing is known
 */
class NoPictureFacts implements PictureFactsInterface
{
    /**
     * @inheritDoc
     */
    public function getWidth(string $path): ?int
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function getLightUnderText(CheckSubjectInterface $subject, SliderItemInterface $item): ?array
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function getWeight(CheckSubjectInterface $subject, array $paths): ?int
    {
        return null;
    }
}
