<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Preview;

use Hryvinskyi\ContentSliderApi\Api\Preview\SliderPreviewInterface;
use Hryvinskyi\ContentSliderApi\Api\Preview\SliderPreviewProviderInterface;

/**
 * The preview of the module that draws sliders on the storefront, when the shop has one
 *
 * That module hands its preview over as the argument, in its global `di.xml`.
 */
class SliderPreviewProvider implements SliderPreviewProviderInterface
{
    /**
     * @param SliderPreviewInterface|null $preview
     */
    public function __construct(private readonly ?SliderPreviewInterface $preview = null)
    {
    }

    /**
     * @inheritDoc
     */
    public function get(): ?SliderPreviewInterface
    {
        return $this->preview;
    }
}
