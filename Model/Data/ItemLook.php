<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Data;

use Hryvinskyi\ContentSliderApi\Api\Data\ItemLookInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\Shade;
use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;
use Hryvinskyi\UiFormElements\Api\Settings\Position;

/**
 * The parts of a look an item sets for itself
 */
class ItemLook implements ItemLookInterface
{
    private const STRONGEST = 80;

    /**
     * @param Position|null $position
     * @param TextColour|null $textColour
     * @param Shade|null $shade
     * @param int|null $shadeStrength
     * @throws \InvalidArgumentException when the shade is stronger than one may be
     */
    public function __construct(
        private readonly ?Position $position = null,
        private readonly ?TextColour $textColour = null,
        private readonly ?Shade $shade = null,
        private readonly ?int $shadeStrength = null
    ) {
        if ($shadeStrength !== null && ($shadeStrength < 0 || $shadeStrength > self::STRONGEST)) {
            throw new \InvalidArgumentException(sprintf('A shade goes from 0 to %d percent.', self::STRONGEST));
        }
    }

    /**
     * @inheritDoc
     */
    public function getPosition(): ?Position
    {
        return $this->position;
    }

    /**
     * @inheritDoc
     */
    public function getTextColour(): ?TextColour
    {
        return $this->textColour;
    }

    /**
     * @inheritDoc
     */
    public function getShade(): ?Shade
    {
        return $this->shade;
    }

    /**
     * @inheritDoc
     */
    public function getShadeStrength(): ?int
    {
        return $this->shadeStrength;
    }
}
