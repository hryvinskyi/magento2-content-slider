<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model;

use Hryvinskyi\ContentSlider\Model\Store\SliderStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderCodesInterface;
use Magento\Framework\Filter\Translit;

/**
 * Writes names in Latin letters and makes codes of them
 *
 * The shop's own table of letters comes first, so a name reads as it does in the shop's addresses.
 */
class SliderCodes implements SliderCodesInterface
{
    private const LONGEST = 64;

    /**
     * Letters without a sound of their own: the shop's table makes a dash of them in the middle of a word
     */
    private const SILENT = ['ь', 'ъ', 'Ь', 'Ъ'];

    /**
     * @param SliderStoreInterface $sliders
     * @param Translit $shopLetters
     */
    public function __construct(
        private readonly SliderStoreInterface $sliders,
        private readonly Translit $shopLetters
    ) {
    }

    /**
     * @inheritDoc
     */
    public function fromName(string $name): string
    {
        $composed = (string) normalizer_normalize($name, \Normalizer::FORM_C);
        $known = $this->shopLetters->filter(str_replace(self::SILENT, '', $composed));
        $latin = strtolower((string) transliterator_transliterate('Any-Latin; Latin-ASCII', $known));
        $code = trim((string) preg_replace('~[^a-z0-9]+~', '-', $latin), '-');

        return rtrim(substr($code, 0, self::LONGEST), '-');
    }

    /**
     * @inheritDoc
     */
    public function isFree(string $code): bool
    {
        return !$this->sliders->hasCode($code);
    }
}
