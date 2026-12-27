<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Usage;

use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;

/**
 * Keeps up with which pages and blocks of the CMS name which sliders
 *
 * Each is read when it is saved. A text can also change past the shop, by an import or a restored database, so all are
 * read again every night. The night keeps each text by itself and does not start from nothing: what is saved while it
 * runs stays kept, and at no moment is a slider told to be used nowhere.
 */
class UseIndex
{
    /**
     * @param SliderCodeFinder $finder
     * @param CmsTextsInterface $texts
     * @param UseStoreInterface $uses
     */
    public function __construct(
        private readonly SliderCodeFinder $finder,
        private readonly CmsTextsInterface $texts,
        private readonly UseStoreInterface $uses
    ) {
    }

    /**
     * Keep what a page or block names now
     *
     * @param PageKind $kind
     * @param int $entityId
     * @param string $title
     * @param string $text
     * @return void
     */
    public function follow(PageKind $kind, int $entityId, string $title, string $text): void
    {
        $this->uses->put($kind, $entityId, $title, $this->finder->find($text));
    }

    /**
     * Read every page and block again
     *
     * @return void
     */
    public function rebuild(): void
    {
        foreach ($this->texts->getAll() as $text) {
            $this->follow($text['kind'], $text['id'], $text['title'], $text['text']);
        }
        $this->uses->forgetGone();
    }
}
