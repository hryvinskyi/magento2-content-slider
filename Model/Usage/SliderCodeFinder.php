<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSliderApi\Api\SliderUsesInterface;

/**
 * Finds the sliders that a text of the CMS names
 *
 * The page editor of the admin keeps the quotes of a directive escaped, so escaped ones count as quotes.
 */
class SliderCodeFinder
{
    /**
     * The parameter that holds the code, by the directive
     */
    private const PARAMETERS = [
        'content_slider' => 'id',
        'widget' => SliderUsesInterface::WIDGET_PARAMETER,
    ];
    private const ESCAPED_QUOTES = ['&quot;' => '"', '&#34;' => '"', '&#39;' => "'", '&#039;' => "'"];
    private const DIRECTIVE = '/\{\{(content_slider|widget)\s(.*?)\}\}/s';
    private const VALUE = '/(?:^|\s)%s\s*=\s*(?|"([^"]*)"|\'([^\']*)\'|([^\s"\']+))/';

    /**
     * Find the codes in a text
     *
     * @param string $text
     * @return list<string> each once, in the order of the text
     */
    public function find(string $text): array
    {
        preg_match_all(self::DIRECTIVE, strtr($text, self::ESCAPED_QUOTES), $directives, PREG_SET_ORDER);
        $codes = [];
        foreach ($directives as [, $name, $parameters]) {
            $isNamed = preg_match(sprintf(self::VALUE, self::PARAMETERS[$name]), $parameters, $found) === 1;
            $codes[] = $isNamed ? trim($found[1]) : '';
        }

        return array_values(array_unique(array_filter($codes, static fn (string $code): bool => $code !== '')));
    }
}
