<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Test\Unit\Double;

use Hryvinskyi\ContentSlider\Model\Usage\CmsTextsInterface;
use Hryvinskyi\ContentSlider\Model\Usage\UseStoreInterface;
use Hryvinskyi\ContentSliderApi\Api\Data\PageKind;

/**
 * The pages and blocks of a shop and what is kept of them, in memory
 */
class TextsOfTheShop implements CmsTextsInterface, UseStoreInterface
{
    /**
     * @var list<array{kind: PageKind, id: int, title: string, text: string}>
     */
    public array $texts = [];

    /**
     * @var array<string,array{string,list<string>}> the title and the codes, by the kind and the id
     */
    public array $kept = [];

    /**
     * @inheritDoc
     */
    public function getAll(): iterable
    {
        return $this->texts;
    }

    /**
     * @inheritDoc
     */
    public function put(PageKind $kind, int $entityId, string $title, array $codes): void
    {
        $this->kept[$kind->value . ' ' . $entityId] = [$title, $codes];
    }

    /**
     * @inheritDoc
     */
    public function remove(PageKind $kind, int $entityId): void
    {
        unset($this->kept[$kind->value . ' ' . $entityId]);
    }

    /**
     * @inheritDoc
     */
    public function forgetGone(): void
    {
        $there = [];
        foreach ($this->texts as $text) {
            $there[$text['kind']->value . ' ' . $text['id']] = true;
        }
        $this->kept = array_intersect_key($this->kept, $there);
    }
}
