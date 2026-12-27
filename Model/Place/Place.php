<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\ContentSlider\Model\Place;

use Hryvinskyi\ContentSliderApi\Api\PlaceInterface;

/**
 * A place described by its wiring
 *
 * A theme or a module makes one with a virtual type of this class. The names are given in English and are rows of
 * its own dictionary. One that is given no words for the middle of a sentence is called by its names there.
 */
class Place implements PlaceInterface
{
    /**
     * @param string $code
     * @param string $pageName
     * @param string $positionName
     * @param string $icon
     * @param int $sortOrder
     * @param string $whereInSentence such as `at the top of the home page`
     * @param string $pageInSentence such as `the home page`
     */
    public function __construct(
        private readonly string $code,
        private readonly string $pageName,
        private readonly string $positionName,
        private readonly string $icon,
        private readonly int $sortOrder,
        private readonly string $whereInSentence = '',
        private readonly string $pageInSentence = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getPageName(): string
    {
        return (string) __($this->pageName);
    }

    /**
     * @inheritDoc
     */
    public function getPositionName(): string
    {
        return (string) __($this->positionName);
    }

    /**
     * @inheritDoc
     */
    public function getWhereInSentence(): string
    {
        return $this->whereInSentence === ''
            ? (string) __('in the place “%1 · %2”', $this->getPageName(), $this->getPositionName())
            : (string) __($this->whereInSentence);
    }

    /**
     * @inheritDoc
     */
    public function getPageInSentence(): string
    {
        return $this->pageInSentence === ''
            ? (string) __('the page “%1”', $this->getPageName())
            : (string) __($this->pageInSentence);
    }

    /**
     * @inheritDoc
     */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /**
     * @inheritDoc
     */
    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}
