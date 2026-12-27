<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Check;

use Hryvinskyi\ContentSliderApi\Api\Data\TextColour;

/**
 * The contrast of a text over a picture, by the formula of the accessibility guidelines
 *
 * The shade is laid over the picture the way a browser does it: each channel moves towards the colour of the shade.
 * Of the picture only its light is known, so it is taken as grey.
 */
class Contrast
{
    /** The least contrast for a title of the size a slider draws */
    public const LEAST = 3.0;

    private const TEXT = [
        TextColour::Dark->value => [35, 31, 26],
        TextColour::Light->value => [251, 246, 237],
    ];
    private const SHADE = [
        TextColour::Dark->value => [251, 246, 237],
        TextColour::Light->value => [26, 20, 14],
    ];

    /**
     * Get the contrast of a text with the part of the picture that is worst for it
     *
     * @param TextColour $colour
     * @param array{darkest:float,brightest:float} $light the luminance of the picture under the text
     * @param float $strength how much of the picture the shade covers, from 0 to 1
     * @return float from 1 to 21
     */
    public function measure(TextColour $colour, array $light, float $strength): float
    {
        $grey = $this->toChannel($colour === TextColour::Dark ? $light['darkest'] : $light['brightest']);
        $under = array_map(
            static fn (int $shade): float => $grey * (1 - $strength) + $shade * $strength,
            self::SHADE[$colour->value]
        );
        $one = $this->toLuminance($under);
        $other = $this->toLuminance(self::TEXT[$colour->value]);

        return (max($one, $other) + 0.05) / (min($one, $other) + 0.05);
    }

    /**
     * Get the channel of the grey that has a luminance
     *
     * @param float $luminance
     * @return float from 0 to 255
     */
    private function toChannel(float $luminance): float
    {
        return 255 * ($luminance <= 0.0031308 ? $luminance * 12.92 : 1.055 * $luminance ** (1 / 2.4) - 0.055);
    }

    /**
     * Get the luminance of a colour
     *
     * @param list<int|float> $channels red, green and blue from 0 to 255
     * @return float from 0 to 1
     */
    private function toLuminance(array $channels): float
    {
        [$red, $green, $blue] = array_map(static function (int|float $channel): float {
            $part = $channel / 255;

            return $part <= 0.04045 ? $part / 12.92 : (($part + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }
}
