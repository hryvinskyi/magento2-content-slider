<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSliderApi\Api\Data\CheckSubjectInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\SliderItemInterface;
use Hryvinskyi\ContentSliderApi\Api\PictureFactsInterface;

/**
 * Pictures of which everything is known that a test says
 */
class KnownPictures implements PictureFactsInterface
{
    /**
     * @param array<string,int> $widths by the path
     * @param array<string,array{darkest: float, brightest: float}> $light by the path
     * @param array<string,int> $bytes by the path
     */
    public function __construct(
        private readonly array $widths = [],
        private readonly array $light = [],
        private readonly array $bytes = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getWidth(string $path): ?int
    {
        return $this->widths[$path] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function getLightUnderText(CheckSubjectInterface $subject, SliderItemInterface $item): ?array
    {
        return $this->light[$item->getPicture()?->getPath() ?? ''] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function getWeight(CheckSubjectInterface $subject, array $paths): ?int
    {
        $known = array_intersect_key($this->bytes, array_flip($paths));

        return $known === [] ? null : array_sum($known);
    }
}
