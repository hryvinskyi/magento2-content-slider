<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Usage\PageUse;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;
use Hryvinskyi\ContentSliderApi\Api\Data\PageUseInterface;
use Hryvinskyi\ContentSliderApi\Api\SliderUsesInterface;

/**
 * The pages that name sliders, as a test says
 */
class NamedInPages implements SliderUsesInterface
{
    /**
     * @param array<string,list<string>> $titles by the code of the slider
     */
    public function __construct(private readonly array $titles = [])
    {
    }

    /**
     * @inheritDoc
     */
    public function getAll(): array
    {
        return array_map($this->pages(...), $this->titles);
    }

    /**
     * @inheritDoc
     */
    public function ofSlider(string $code): array
    {
        return $this->pages($this->titles[$code] ?? []);
    }

    /**
     * Get pages by their titles
     *
     * @param list<string> $titles
     * @return list<PageUseInterface>
     */
    private function pages(array $titles): array
    {
        return array_map(
            static fn (string $title, int $rank): PageUseInterface => new PageUse(PageKind::Page, $rank + 1, $title),
            $titles,
            array_keys($titles)
        );
    }
}
